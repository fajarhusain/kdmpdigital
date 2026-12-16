<?php

namespace App\Modules\Fertilizer\Services;

use App\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Services\IdentityProtector;
use App\Modules\Fertilizer\Models\AllocationPeriod;
use App\Modules\Fertilizer\Models\Farmer;
use App\Modules\Fertilizer\Models\FarmerAllocation;
use App\Modules\Fertilizer\Models\FarmerGroup;
use App\Modules\Fertilizer\Models\Fertilizer;
use App\Modules\Fertilizer\Models\ImportBatch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Impor alokasi pupuk dari berkas CSV resmi (format e-RDKK yang diberikan
 * pemerintah/pihak berwenang). Sistem TIDAK mengklaim integrasi API apa pun.
 * Setiap impor dicatat: sumber, nama berkas, pengimpor, jumlah baris,
 * baris gagal, dan tanggal.
 */
class AllocationImportService
{
    public const REQUIRED_COLUMNS = ['nik', 'nama', 'pupuk', 'jumlah', 'periode_mulai', 'periode_selesai'];

    public const COLUMNS = [
        'nik', 'nama', 'kelompok_tani', 'komoditas', 'pupuk', 'jumlah',
        'periode_mulai', 'periode_selesai', 'referensi',
    ];

    public function __construct(
        private readonly FarmerService $farmers,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Baca dan validasi berkas tanpa menyimpan apa pun.
     *
     * @return array{header: list<string>, rows: list<array{line:int, data:array<string,string>, status:string, messages:list<string>}>, total:int, ok:int, failed:int}
     */
    public function preview(string $path): array
    {
        if (! is_file($path)) {
            throw ValidationException::withMessages(['file' => 'Berkas tidak ditemukan.']);
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'Berkas tidak dapat dibaca.']);
        }

        $firstLine = (string) fgets($handle);
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine) ?? $firstLine;
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $header = array_map(fn ($value) => strtolower(trim((string) $value)), str_getcsv($firstLine, $delimiter));
        $missing = array_diff(self::REQUIRED_COLUMNS, $header);

        if ($missing !== []) {
            fclose($handle);

            throw ValidationException::withMessages([
                'file' => 'Kolom wajib tidak ditemukan: '.implode(', ', $missing).'.',
            ]);
        }

        $rows = [];
        $seen = [];
        $lineNumber = 1;

        // Lewati baris header yang sudah dibaca.
        fgetcsv($handle, 0, $delimiter);

        while (($line = fgetcsv($handle, 0, $delimiter)) !== false) {
            $lineNumber++;

            if ($line === [null] || trim(implode('', $line)) === '') {
                continue;
            }

            $data = [];

            foreach ($header as $index => $column) {
                $data[$column] = trim((string) ($line[$index] ?? ''));
            }

            $messages = $this->validateRow($data);

            $key = $data['nik'].'|'.$data['pupuk'].'|'.$data['periode_mulai'].'|'.$data['periode_selesai'];

            if (isset($seen[$key])) {
                $messages[] = 'Duplikat di dalam berkas (baris '.$seen[$key].').';
            }

            $seen[$key] ??= $lineNumber;

            $rows[] = [
                'line' => $lineNumber,
                'data' => $data,
                'status' => $messages === [] ? 'ok' : 'error',
                'messages' => $messages,
            ];
        }

        fclose($handle);

        $ok = count(array_filter($rows, fn (array $row): bool => $row['status'] === 'ok'));

        return [
            'header' => $header,
            'rows' => $rows,
            'total' => count($rows),
            'ok' => $ok,
            'failed' => count($rows) - $ok,
        ];
    }

    /**
     * Simpan baris valid. Baris gagal dilaporkan, tidak menggagalkan seluruh impor.
     *
     * @param  array{rows: list<array{line:int, data:array<string,string>, status:string, messages:list<string>}>}  $preview
     */
    public function commit(array $preview, string $filename, string $source, User $user): ImportBatch
    {
        if (trim($source) === '') {
            throw ValidationException::withMessages(['source' => 'Sumber data wajib diisi.']);
        }

        $batch = ImportBatch::create([
            'filename' => mb_substr($filename, 0, 255),
            'source' => mb_substr($source, 0, 150),
            'rows_total' => count($preview['rows']),
            'rows_imported' => 0,
            'rows_failed' => 0,
            'errors' => [],
            'imported_by' => $user->getKey(),
        ]);

        $imported = 0;
        $errors = [];

        foreach ($preview['rows'] as $row) {
            if ($row['status'] !== 'ok') {
                $errors[] = ['line' => $row['line'], 'messages' => $row['messages']];

                continue;
            }

            try {
                DB::transaction(function () use ($row, $source, $batch, $user): void {
                    $data = $row['data'];
                    $fertilizer = Fertilizer::query()->where('name', $data['pupuk'])->first();

                    if ($fertilizer === null) {
                        throw ValidationException::withMessages(['pupuk' => 'Pupuk tidak terdaftar: '.$data['pupuk']]);
                    }

                    $farmer = Farmer::query()
                        ->whereHas('person', fn ($query) => $query->where('nik_hash', app(IdentityProtector::class)
                            ->blindIndex(IdentityProtector::TYPE_NIK, $data['nik'])))
                        ->first();

                    if ($farmer === null) {
                        $group = $data['kelompok_tani'] !== ''
                            ? FarmerGroup::query()->firstOrCreate(
                                ['name' => $data['kelompok_tani']],
                                ['code' => 'KT-'.substr(sha1($data['kelompok_tani']), 0, 8)],
                            )
                            : null;

                        $farmer = $this->farmers->create([
                            'nik' => $data['nik'],
                            'name' => $data['nama'],
                            'farmer_group_id' => $group?->getKey(),
                        ], $user);
                    }

                    $period = AllocationPeriod::query()
                        ->whereDate('starts_at', $data['periode_mulai'])
                        ->whereDate('ends_at', $data['periode_selesai'])
                        ->first();

                    if ($period === null) {
                        $period = AllocationPeriod::create([
                            'name' => 'Periode '.Carbon::parse($data['periode_mulai'])->format('d/m/Y').' – '.Carbon::parse($data['periode_selesai'])->format('d/m/Y'),
                            'starts_at' => $data['periode_mulai'],
                            'ends_at' => $data['periode_selesai'],
                            'is_active' => true,
                        ]);
                    }

                    $exists = FarmerAllocation::query()
                        ->where('allocation_period_id', $period->getKey())
                        ->where('farmer_id', $farmer->getKey())
                        ->where('fertilizer_id', $fertilizer->getKey())
                        ->exists();

                    if ($exists) {
                        throw ValidationException::withMessages(['alokasi' => 'Alokasi untuk petani, pupuk, dan periode ini sudah ada.']);
                    }

                    FarmerAllocation::create([
                        'allocation_period_id' => $period->getKey(),
                        'farmer_id' => $farmer->getKey(),
                        'fertilizer_id' => $fertilizer->getKey(),
                        'allocated_quantity' => bcadd($data['jumlah'], '0', 3),
                        'redeemed_quantity' => 0,
                        'reference_number' => $data['referensi'] ?: null,
                        'source' => $source,
                        'verification_status' => 'menunggu',
                        'import_batch_id' => $batch->getKey(),
                    ]);
                });

                $imported++;
            } catch (ValidationException $exception) {
                $errors[] = ['line' => $row['line'], 'messages' => collect($exception->errors())->flatten()->all()];
            }
        }

        $batch->forceFill([
            'rows_imported' => $imported,
            'rows_failed' => count($errors),
            'errors' => $errors,
        ])->save();

        $this->audit->log('fertilizer.allocation.imported', $batch, [], [
            'filename' => $batch->filename,
            'source' => $batch->source,
            'imported' => $imported,
            'failed' => count($errors),
        ], 'Impor alokasi pupuk', $user->getKey());

        return $batch->fresh();
    }

    /**
     * @param  array<string, string>  $data
     * @return list<string>
     */
    private function validateRow(array $data): array
    {
        $messages = [];

        if (! preg_match('/^\d{16}$/', $data['nik'] ?? '')) {
            $messages[] = 'NIK harus 16 digit.';
        }

        if (($data['nama'] ?? '') === '') {
            $messages[] = 'Nama petani wajib diisi.';
        }

        if (($data['pupuk'] ?? '') === '') {
            $messages[] = 'Jenis pupuk wajib diisi.';
        } elseif (! Fertilizer::query()->where('name', $data['pupuk'])->exists()) {
            $messages[] = 'Pupuk tidak terdaftar: '.$data['pupuk'].'.';
        }

        if (! is_numeric($data['jumlah'] ?? '') || bccomp($data['jumlah'], '0', 3) <= 0) {
            $messages[] = 'Jumlah harus angka lebih dari nol.';
        }

        foreach (['periode_mulai', 'periode_selesai'] as $dateField) {
            if (! $this->isDate($data[$dateField] ?? '')) {
                $messages[] = 'Tanggal '.$dateField.' tidak valid (format YYYY-MM-DD).';
            }
        }

        if ($this->isDate($data['periode_mulai'] ?? '') && $this->isDate($data['periode_selesai'] ?? '')
            && $data['periode_mulai'] > $data['periode_selesai']) {
            $messages[] = 'Tanggal mulai melewati tanggal selesai.';
        }

        return $messages;
    }

    private function isDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
