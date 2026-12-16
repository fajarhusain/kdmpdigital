<?php

namespace Tests\Feature\Fertilizer;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Fertilizer\Models\Farmer;
use App\Modules\Fertilizer\Models\FarmerAllocation;
use App\Modules\Fertilizer\Models\Fertilizer;
use App\Modules\Fertilizer\Models\ImportBatch;
use App\Modules\Fertilizer\Services\AllocationImportService;
use App\Modules\Fertilizer\Services\FarmerService;
use App\Modules\Fertilizer\Services\FertilizerStockService;
use App\Modules\Fertilizer\Services\RedemptionService;
use App\Modules\Finance\Database\Seeders\FinanceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AllocationTest extends TestCase
{
    use RefreshDatabase;

    private User $petugas;

    private Fertilizer $fertilizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccessSeeder::class);
        $this->seed(FinanceSeeder::class);

        $this->petugas = User::factory()->create();
        $this->petugas->assignRole('petugas_pupuk');

        $this->fertilizer = Fertilizer::create(['name' => 'Urea', 'unit' => 'kg', 'price' => '2500']);
    }

    private function csv(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'kdmp-csv-');
        $handle = fopen($path, 'wb');
        fputcsv($handle, ['nik', 'nama', 'kelompok_tani', 'komoditas', 'pupuk', 'jumlah', 'periode_mulai', 'periode_selesai', 'referensi']);

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        fclose($handle);

        return $path;
    }

    public function test_farmer_is_created_from_nik_and_can_be_verified(): void
    {
        $farmer = app(FarmerService::class)->create([
            'nik' => '9999000000000401',
            'name' => 'Petani Fiktif',
        ], $this->petugas);

        $this->assertSame('9999********0401', $farmer->person->maskedNik());
        $this->assertFalse($farmer->isVerified());

        app(FarmerService::class)->verify($farmer, $this->petugas);

        $this->assertTrue($farmer->fresh()->isVerified());
        $this->assertDatabaseHas('audit_logs', ['event' => 'farmer.verified']);
    }

    public function test_preview_rejects_invalid_rows_without_saving(): void
    {
        $preview = app(AllocationImportService::class)->preview($this->csv([
            ['9999000000000402', 'Petani Valid', 'Tani Makmur', 'Padi', 'Urea', '50', '2026-01-01', '2026-06-30', 'REF-1'],
            ['123', 'NIK Salah', '', '', 'Urea', '10', '2026-01-01', '2026-06-30', ''],
            ['9999000000000403', 'Pupuk Salah', '', '', 'Tidak Ada', '10', '2026-01-01', '2026-06-30', ''],
            ['9999000000000404', 'Tanggal Salah', '', '', 'Urea', '10', '2026-06-30', '2026-01-01', ''],
            ['9999000000000402', 'Duplikat', '', '', 'Urea', '50', '2026-01-01', '2026-06-30', 'REF-1'],
        ]));

        $this->assertSame(5, $preview['total']);
        $this->assertSame(1, $preview['ok']);
        $this->assertSame(4, $preview['failed']);
        $this->assertSame(0, Farmer::query()->count());
        $this->assertSame(0, FarmerAllocation::query()->count());
    }

    public function test_preview_rejects_missing_columns(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'kdmp-csv-');
        file_put_contents($path, "nik,nama\n9999000000000405,Petani\n");

        $this->expectException(ValidationException::class);

        app(AllocationImportService::class)->preview($path);
    }

    public function test_commit_imports_valid_rows_and_reports_failures(): void
    {
        $service = app(AllocationImportService::class);
        $path = $this->csv([
            ['9999000000000406', 'Petani Impor', 'Tani Maju', 'Padi', 'Urea', '40', '2026-01-01', '2026-06-30', 'REF-9'],
            ['9999000000000407', 'Petani Kedua', 'Tani Maju', 'Padi', 'Urea', '25', '2026-01-01', '2026-06-30', 'REF-9'],
            ['bad', 'Gagal', '', '', 'Urea', '5', '2026-01-01', '2026-06-30', ''],
        ]);

        $preview = $service->preview($path);
        $batch = $service->commit($preview, 'e-rdkk-test.csv', 'Impor resmi e-RDKK (uji)', $this->petugas);

        $this->assertSame(3, $batch->rows_total);
        $this->assertSame(2, $batch->rows_imported);
        $this->assertSame(1, $batch->rows_failed);
        $this->assertCount(1, $batch->errors);
        $this->assertSame(1, ImportBatch::query()->count());
        $this->assertSame(2, FarmerAllocation::query()->count());
        $this->assertSame('Impor resmi e-RDKK (uji)', FarmerAllocation::query()->first()->source);

        // Baris sama diimpor ulang → gagal karena duplikasi.
        $again = $service->commit($service->preview($path), 'e-rdkk-test.csv', 'Impor resmi e-RDKK (uji)', $this->petugas);
        $this->assertSame(0, $again->rows_imported);
    }

    public function test_redemption_cannot_exceed_allocation_or_use_unverified_allocation(): void
    {
        $service = app(AllocationImportService::class);
        $preview = $service->preview($this->csv([
            ['9999000000000408', 'Petani Tebus', '', 'Padi', 'Urea', '20', '2026-01-01', '2026-06-30', 'REF-2'],
        ]));

        $service->commit($preview, 'alokasi.csv', 'Impor resmi e-RDKK (uji)', $this->petugas);

        $allocation = FarmerAllocation::query()->firstOrFail();
        $farmer = $allocation->farmer;
        app(FarmerService::class)->verify($farmer, $this->petugas);
        app(FertilizerStockService::class)->receive($this->fertilizer, '100', $this->petugas);

        $this->expectException(ValidationException::class);

        app(RedemptionService::class)->redeem($farmer->fresh(), [
            ['allocation_id' => $allocation->id, 'quantity' => '5'],
        ], (string) Str::uuid(), $this->petugas);
    }

    public function test_redemption_succeeds_reduces_stock_and_allocation(): void
    {
        $service = app(AllocationImportService::class);
        $service->commit($service->preview($this->csv([
            ['9999000000000409', 'Petani Sukses', '', 'Padi', 'Urea', '20', '2026-01-01', '2026-06-30', 'REF-3'],
        ])), 'alokasi.csv', 'Impor resmi e-RDKK (uji)', $this->petugas);

        $allocation = FarmerAllocation::query()->firstOrFail();
        $allocation->forceFill(['verification_status' => 'terverifikasi'])->save();
        $farmer = $allocation->farmer;
        app(FarmerService::class)->verify($farmer, $this->petugas);

        app(FertilizerStockService::class)->receive($this->fertilizer, '100', $this->petugas);

        $distribution = app(RedemptionService::class)->redeem($farmer->fresh(), [
            ['allocation_id' => $allocation->id, 'quantity' => '8'],
        ], 'tebus-1', $this->petugas);

        $this->assertSame('20000.00', $distribution->total);
        $this->assertSame('8.000', $allocation->fresh()->redeemed_quantity);
        $this->assertDatabaseHas('journal_entries', ['source_type' => 'fertilizer_distribution', 'source_id' => $distribution->id]);
        $this->assertSame('12.000', $allocation->fresh()->remaining());
        $this->assertSame('92.000', $this->fertilizer->fresh()->stock());

        $second = app(RedemptionService::class)->redeem($farmer->fresh(), [
            ['allocation_id' => $allocation->id, 'quantity' => '12'],
        ], 'tebus-2', $this->petugas);
        $this->assertSame('0.000', $allocation->fresh()->remaining());
        $this->assertSame('80.000', $this->fertilizer->fresh()->stock());
    }

    public function test_redemption_is_idempotent_and_cancellation_restores_state(): void
    {
        $service = app(AllocationImportService::class);
        $service->commit($service->preview($this->csv([
            ['9999000000000410', 'Petani Batal', '', 'Padi', 'Urea', '10', '2026-01-01', '2026-06-30', 'REF-4'],
        ])), 'alokasi.csv', 'Impor resmi e-RDKK (uji)', $this->petugas);

        $allocation = FarmerAllocation::query()->firstOrFail();
        $allocation->forceFill(['verification_status' => 'terverifikasi'])->save();
        $farmer = $allocation->farmer;
        app(FarmerService::class)->verify($farmer, $this->petugas);
        app(FertilizerStockService::class)->receive($this->fertilizer, '50', $this->petugas);

        $first = app(RedemptionService::class)->redeem($farmer->fresh(), [
            ['allocation_id' => $allocation->id, 'quantity' => '4'],
        ], 'idem-1', $this->petugas);

        $again = app(RedemptionService::class)->redeem($farmer->fresh(), [
            ['allocation_id' => $allocation->id, 'quantity' => '4'],
        ], 'idem-1', $this->petugas);

        $this->assertTrue($first->is($again));
        $this->assertSame('46.000', $this->fertilizer->fresh()->stock());

        app(RedemptionService::class)->cancel($first, $this->petugas, 'Salah input');

        $this->assertSame('10.000', $allocation->fresh()->remaining());
        $this->assertSame('50.000', $this->fertilizer->fresh()->stock());
        $this->assertSame('dibatalkan', $first->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['event' => 'fertilizer.redemption.cancelled']);
    }
}
