<?php

namespace App\Modules\Finance\Services;

use App\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Finance\Models\ChartOfAccount;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Finance\Models\JournalLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Jurnal double-entry. Aturan:
 * - total debit HARUS sama dengan total kredit dan lebih dari nol;
 * - jurnal posted tidak boleh diubah/dihapus, koreksi melalui jurnal balik;
 * - semua nominal dihitung dengan bcmath (tanpa float).
 */
class JournalService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  list<array{account:string|int, debit?:string|int|float|null, credit?:string|int|float|null, description?:string|null}>  $lines
     */
    public function post(
        array $lines,
        string $date,
        string $description,
        string $sourceType,
        ?int $sourceId = null,
        ?User $user = null,
    ): JournalEntry {
        if ($lines === []) {
            throw ValidationException::withMessages(['lines' => 'Jurnal tanpa baris.']);
        }

        $normalized = [];
        $debitTotal = '0.00';
        $creditTotal = '0.00';

        foreach ($lines as $line) {
            $account = $this->resolveAccount($line['account'] ?? null);
            $debit = $this->amount($line['debit'] ?? 0);
            $credit = $this->amount($line['credit'] ?? 0);

            if (bccomp($debit, '0', 2) > 0 && bccomp($credit, '0', 2) > 0) {
                throw ValidationException::withMessages(['lines' => 'Satu baris hanya boleh debit atau kredit.']);
            }

            if (bccomp($debit, '0', 2) === 0 && bccomp($credit, '0', 2) === 0) {
                throw ValidationException::withMessages(['lines' => 'Baris jurnal bernilai nol tidak diizinkan.']);
            }

            $debitTotal = bcadd($debitTotal, $debit, 2);
            $creditTotal = bcadd($creditTotal, $credit, 2);

            $normalized[] = [
                'account_id' => $account->getKey(),
                'debit' => $debit,
                'credit' => $credit,
                'description' => $line['description'] ?? null,
            ];
        }

        if (bccomp($debitTotal, '0', 2) === 0) {
            throw ValidationException::withMessages(['lines' => 'Jurnal bernilai nol tidak diizinkan.']);
        }

        if (bccomp($debitTotal, $creditTotal, 2) !== 0) {
            throw ValidationException::withMessages([
                'lines' => "Jurnal tidak seimbang: debit {$debitTotal} vs kredit {$creditTotal}.",
            ]);
        }

        return DB::transaction(function () use ($normalized, $date, $description, $sourceType, $sourceId, $user, $debitTotal, $creditTotal): JournalEntry {
            $entry = JournalEntry::create([
                'number' => 'TMP-'.uniqid(),
                'date' => $date,
                'description' => $description,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'status' => 'posted',
                'total_debit' => $debitTotal,
                'total_credit' => $creditTotal,
                'posted_by' => $user?->getKey(),
                'posted_at' => now(),
            ]);

            $entry->forceFill([
                'number' => 'JV-'.now()->format('Ymd').'-'.str_pad((string) $entry->getKey(), 5, '0', STR_PAD_LEFT),
            ])->saveQuietly();

            foreach ($normalized as $line) {
                JournalLine::create($line + ['journal_entry_id' => $entry->getKey()]);
            }

            $this->audit->log('journal.posted', $entry, [], [
                'number' => $entry->number,
                'total_debit' => $debitTotal,
                'source_type' => $sourceType,
            ], 'Jurnal diposting', $user?->getKey());

            return $entry->fresh(['lines.account']);
        });
    }

    public function reverse(JournalEntry $entry, string $reason, ?User $user = null): JournalEntry
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembalikan wajib diisi.']);
        }

        if ($entry->status !== 'posted') {
            throw ValidationException::withMessages(['entry' => 'Hanya jurnal berstatus posted yang dapat dibalik.']);
        }

        if (JournalEntry::query()->where('reversal_of_id', $entry->getKey())->exists()) {
            throw ValidationException::withMessages(['entry' => 'Jurnal ini sudah memiliki jurnal balik.']);
        }

        return DB::transaction(function () use ($entry, $reason, $user): JournalEntry {
            $entry->loadMissing('lines');

            $lines = $entry->lines->map(fn (JournalLine $line) => [
                'account' => $line->account_id,
                'debit' => (string) $line->credit,
                'credit' => (string) $line->debit,
                'description' => 'Pembalikan: '.$line->description,
            ])->all();

            $reversal = $this->post(
                $lines,
                now()->toDateString(),
                'Pembalikan '.$entry->number.' — '.$reason,
                $entry->source_type.'_reversal',
                $entry->source_id,
                $user,
            );

            $reversal->forceFill(['reversal_of_id' => $entry->getKey()])->saveQuietly();
            $entry->forceFill(['status' => 'reversed'])->saveQuietly();

            $this->audit->log('journal.reversed', $entry, [], ['reason' => $reason, 'reversal' => $reversal->number], 'Jurnal dibalik', $user?->getKey());

            return $reversal->fresh(['lines.account']);
        });
    }

    public function resolveAccount(string|int|null $account): ChartOfAccount
    {
        $model = is_int($account) || ctype_digit((string) $account)
            ? ChartOfAccount::query()->whereKey((int) $account)->first()
            : ChartOfAccount::query()->where('code', (string) $account)->first();

        if ($model === null) {
            throw ValidationException::withMessages([
                'account' => 'Akun tidak ditemukan: '.$account.'. Periksa bagan akun.',
            ]);
        }

        if (! $model->is_active) {
            throw ValidationException::withMessages(['account' => 'Akun tidak aktif: '.$model->code]);
        }

        return $model;
    }

    private function amount(string|int|float|null $value): string
    {
        $amount = trim((string) ($value ?? '0'));

        if ($amount === '' || ! is_numeric($amount)) {
            throw ValidationException::withMessages(['lines' => 'Nominal jurnal tidak valid.']);
        }

        return bcadd($amount, '0', 2);
    }
}
