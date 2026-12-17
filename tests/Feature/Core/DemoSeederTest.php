<?php

namespace Tests\Feature\Core;

use App\Models\User;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\StockBalance;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'DemoSimulasi-123456';

    protected function setUp(): void
    {
        parent::setUp();

        putenv('KDMP_DEMO_PASSWORD='.self::PASSWORD);
        $_ENV['KDMP_DEMO_PASSWORD'] = self::PASSWORD;
        $_SERVER['KDMP_DEMO_PASSWORD'] = self::PASSWORD;

        $this->seed(DemoSeeder::class);
    }

    protected function tearDown(): void
    {
        putenv('KDMP_DEMO_PASSWORD');
        unset($_ENV['KDMP_DEMO_PASSWORD'], $_SERVER['KDMP_DEMO_PASSWORD']);

        parent::tearDown();
    }

    private function demo(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    public function test_demo_accounts_have_distinct_roles_and_known_password(): void
    {
        $expectations = [
            'demo.superadmin@example.test' => 'super_admin',
            'demo.admin@example.test' => 'admin_koperasi',
            'demo.kasir@example.test' => 'kasir_minimarket',
            'demo.verifikator@example.test' => 'petugas_verifikasi',
            'demo.lpg@example.test' => 'petugas_lpg',
            'demo.pupuk@example.test' => 'petugas_pupuk',
            'demo.warga@example.test' => 'masyarakat',
        ];

        foreach ($expectations as $email => $role) {
            $user = $this->demo($email);

            $this->assertTrue($user->hasRole($role), "{$email} tidak memiliki role {$role}");
            $this->assertTrue(Hash::check(self::PASSWORD, $user->password), "{$email} password tidak cocok");
            $this->assertTrue($user->is_active);
        }
    }

    public function test_super_admin_demo_can_open_audit_and_users(): void
    {
        $this->actingAs($this->demo('demo.superadmin@example.test'))
            ->get('/admin/users')->assertSuccessful();

        $this->actingAs($this->demo('demo.superadmin@example.test'))
            ->get('/admin/audit-logs')->assertSuccessful();
    }

    public function test_admin_koperasi_demo_can_open_users_but_not_audit(): void
    {
        $admin = $this->demo('demo.admin@example.test');

        $this->assertTrue($admin->can('user.view'));
        $this->assertFalse($admin->can('audit.view'));

        $this->actingAs($admin)->get('/admin/users')->assertSuccessful();
        $this->actingAs($admin)->get('/admin/audit-logs')->assertForbidden();
    }

    public function test_kasir_demo_only_gets_pos_and_sales(): void
    {
        $kasir = $this->demo('demo.kasir@example.test');

        $this->assertTrue($kasir->can('retail.pos.use'));
        $this->assertFalse($kasir->can('user.view'));

        $this->actingAs($kasir)->get('/admin/pos-page')->assertSuccessful();
        $this->actingAs($kasir)->get('/admin/users')->assertForbidden();
    }

    public function test_warga_demo_cannot_access_admin_panel(): void
    {
        $this->actingAs($this->demo('demo.warga@example.test'))
            ->get('/admin')->assertForbidden();
    }

    public function test_demo_seeder_is_idempotent_and_does_not_duplicate_stock(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(1, User::query()->where('email', 'demo.admin@example.test')->count());
        $this->assertSame(2, Product::query()->count());
        $this->assertSame(
            '20.000',
            (string) StockBalance::query()->where('product_id', Product::query()->orderBy('id')->value('id'))->first()->quantity,
        );
    }
}
