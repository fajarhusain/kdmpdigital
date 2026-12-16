<?php

namespace Tests\Feature\LPG;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Finance\Database\Seeders\FinanceSeeder;
use App\Modules\LPG\Database\Seeders\LpgSeeder;
use App\Modules\LPG\Models\LpgDistribution;
use App\Modules\LPG\Models\LpgDistributionCorrection;
use App\Modules\LPG\Models\LpgProduct;
use App\Modules\LPG\Models\LpgRegistration;
use App\Modules\LPG\Services\DistributionService;
use App\Modules\LPG\Services\LpgStockService;
use App\Modules\LPG\Services\QuotaPolicyService;
use App\Modules\LPG\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DistributionTest extends TestCase
{
    use RefreshDatabase;

    private DistributionService $service;

    private LpgProduct $product;

    private User $petugas;

    private LpgRegistration $registration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccessSeeder::class);
        $this->seed(LpgSeeder::class);
        $this->seed(FinanceSeeder::class);

        $this->service = app(DistributionService::class);
        $this->product = LpgProduct::query()->firstOrFail();

        $this->petugas = User::factory()->create();
        $this->petugas->assignRole('petugas_lpg');

        $this->registration = app(RegistrationService::class)->register([
            'nik' => '9999000000000201',
            'kk_number' => '9999000000000202',
            'name' => 'Penerima LPG Fiktif',
            'address' => 'Dusun Uji',
        ]);

        app(RegistrationService::class)->verify($this->registration, $this->petugas);
        $this->registration->refresh();

        app(LpgStockService::class)->receive($this->product, 10, $this->petugas);
    }

    private function distribute(int $qty = 1, ?string $key = null): LpgDistribution
    {
        return $this->service->distribute(
            $this->registration,
            $this->product,
            $qty,
            $key ?? (string) Str::uuid(),
            $this->petugas,
        );
    }

    public function test_distribution_records_and_reduces_stock(): void
    {
        $distribution = $this->distribute();

        $this->assertMatchesRegularExpression('/^LPGD-\d{8}-\d{5}$/', $distribution->number);
        $this->assertSame('18000.00', $distribution->total);
        $this->assertSame(9, app(LpgStockService::class)->stock($this->product->fresh()));
        $this->assertDatabaseHas('lpg_quota_usage', ['family_id' => $this->registration->family_id, 'quantity' => 1]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'lpg.distribution.created']);
        $this->assertDatabaseHas('journal_entries', ['source_type' => 'lpg_distribution', 'source_id' => $distribution->id, 'status' => 'posted']);
    }

    public function test_quota_is_enforced_server_side(): void
    {
        $this->distribute();

        $this->expectException(ValidationException::class);

        $this->distribute();
    }

    public function test_idempotency_key_prevents_double_distribution(): void
    {
        $first = $this->distribute(1, 'kunci-sama');
        $second = $this->distribute(1, 'kunci-sama');

        $this->assertTrue($first->is($second));
        $this->assertSame(1, LpgDistribution::query()->count());
        $this->assertSame(9, app(LpgStockService::class)->stock($this->product->fresh()));
    }

    public function test_unverified_registration_is_rejected(): void
    {
        $pending = app(RegistrationService::class)->register([
            'nik' => '9999000000000203',
            'kk_number' => '9999000000000204',
            'name' => 'Belum Diverifikasi',
        ]);

        $this->expectException(ValidationException::class);

        $this->service->distribute($pending, $this->product, 1, (string) Str::uuid(), $this->petugas);
    }

    public function test_stock_must_be_sufficient(): void
    {
        $full = app(LpgStockService::class)->stock($this->product);

        $this->expectException(ValidationException::class);

        $this->service->distribute($this->registration, $this->product, $full + 1, (string) Str::uuid(), $this->petugas);
    }

    public function test_cancellation_restores_stock_quota_and_is_audited(): void
    {
        $distribution = $this->distribute();
        $this->service->cancel($distribution, $this->petugas, 'Salah input');

        $this->assertSame(10, app(LpgStockService::class)->stock($this->product->fresh()));
        $this->assertSame('dibatalkan', $distribution->fresh()->status);
        $this->assertSame(1, LpgDistributionCorrection::query()->count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'lpg.distribution.cancelled']);

        // Kuota kembali tersedia setelah pembatalan.
        $this->assertSame(1, $this->distribute()->quantity);
    }

    public function test_next_allowed_date_is_computed_from_policy(): void
    {
        $this->distribute();

        $next = $this->service->nextAllowedDate($this->registration->fresh());

        $this->assertNotNull($next);
        $this->assertSame(now()->addDays(7)->toDateString(), $next->toDateString());
    }

    public function test_quota_follows_active_policy(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin_koperasi');

        app(QuotaPolicyService::class)->activate([
            'name' => 'Dua tabung',
            'max_cylinders' => 2,
            'period_days' => 7,
            'starts_at' => now()->toDateString(),
        ], $admin);

        $this->distribute(1);
        $this->distribute(1);

        $this->assertSame(8, app(LpgStockService::class)->stock($this->product->fresh()));
    }
}
