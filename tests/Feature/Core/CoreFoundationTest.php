<?php

namespace Tests\Feature\Core;

use App\Models\User;
use App\Modules\Core\Database\Seeders\CoreSeeder;
use App\Modules\Core\Models\BusinessUnit;
use App\Modules\Core\Providers\CoreServiceProvider;
use App\Modules\Core\Services\SettingService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CoreFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_uses_indonesian_regional_settings(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('id', config('app.locale'));
    }

    public function test_core_module_is_registered(): void
    {
        $this->assertArrayHasKey(CoreServiceProvider::class, $this->app->getLoadedProviders());
    }

    public function test_core_tables_and_columns_exist(): void
    {
        foreach (['business_units', 'user_units', 'settings', 'audit_logs'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} tidak ada");
        }

        $this->assertTrue(Schema::hasColumns('users', ['phone', 'is_active', 'deactivated_at', 'last_login_at']));
    }

    public function test_core_seeder_is_idempotent(): void
    {
        $this->seed(CoreSeeder::class);
        $this->seed(CoreSeeder::class);

        $this->assertSame(4, BusinessUnit::query()->count());
        $this->assertSame('KDMP DIGITAL', app(SettingService::class)->get('organisasi.nama_aplikasi'));
        $this->assertNull(app(SettingService::class)->get('organisasi.alamat'));
    }

    public function test_seeder_creates_no_user_accounts(): void
    {
        $this->seed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_user_can_be_assigned_to_business_unit_once(): void
    {
        $this->seed(CoreSeeder::class);
        $user = User::factory()->create();
        $lpg = BusinessUnit::query()->where('code', BusinessUnit::LPG)->firstOrFail();

        $user->businessUnits()->attach($lpg, ['is_primary' => true]);

        $this->assertTrue($user->belongsToUnit(BusinessUnit::LPG));
        $this->assertFalse($user->belongsToUnit(BusinessUnit::RETAIL));

        $this->expectException(QueryException::class);
        $user->businessUnits()->attach($lpg);
    }

    public function test_new_users_are_active_by_default(): void
    {
        $user = User::factory()->create()->fresh();

        $this->assertTrue($user->is_active);
    }
}
