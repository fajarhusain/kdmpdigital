<?php

namespace Tests\Feature\Core;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Core\Models\LoginHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccessSeeder::class);
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        return $user;
    }

    public function test_access_seeder_creates_expected_roles_and_permissions(): void
    {
        $this->assertSame(14, Role::query()->count());
        $this->assertSame(count(AccessSeeder::permissions()), Permission::query()->count());
        $this->assertSame(
            Permission::query()->count(),
            Role::findByName('super_admin')->permissions()->count(),
        );
    }

    public function test_access_seeder_is_idempotent(): void
    {
        $roles = Role::query()->count();
        $permissions = Permission::query()->count();

        $this->seed(AccessSeeder::class);

        $this->assertSame($roles, Role::query()->count());
        $this->assertSame($permissions, Permission::query()->count());
    }

    public function test_super_admin_passes_every_gate_check(): void
    {
        $admin = $this->userWithRole('super_admin');

        $this->assertTrue($admin->can('lpg.distribution.create'));
        $this->assertTrue($admin->can('apa.saja.yang.tidak.terdaftar'));
    }

    public function test_active_user_can_login_and_history_is_recorded(): void
    {
        $user = User::factory()->create([
            'email' => 'petugas@example.test',
            'password' => 'rahasia-sekali-123',
            'is_active' => true,
        ]);

        $this->assertTrue(Auth::attempt(['email' => $user->email, 'password' => 'rahasia-sekali-123']));

        $this->assertDatabaseHas('login_histories', [
            'user_id' => $user->id,
            'successful' => true,
        ]);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_failed_login_is_recorded_without_password(): void
    {
        $user = User::factory()->create([
            'email' => 'gagal@example.test',
            'password' => 'rahasia-sekali-123',
            'is_active' => true,
        ]);

        $this->assertFalse(Auth::attempt(['email' => $user->email, 'password' => 'salah']));

        $this->assertDatabaseHas('login_histories', [
            'user_id' => $user->id,
            'successful' => false,
            'failure_reason' => 'ditolak',
        ]);
        $this->assertSame(1, LoginHistory::query()->count());
        $this->assertStringNotContainsString('salah', json_encode(LoginHistory::query()->first()->toArray()));
    }

    public function test_inactive_account_cannot_login(): void
    {
        $user = User::factory()->create([
            'email' => 'nonaktif@example.test',
            'password' => 'rahasia-sekali-123',
            'is_active' => false,
        ]);

        $this->expectException(ValidationException::class);

        Auth::attempt(['email' => $user->email, 'password' => 'rahasia-sekali-123']);
    }

    public function test_filament_login_page_is_available(): void
    {
        $this->get('/admin/login')->assertSuccessful();
    }

    public function test_staff_can_open_admin_panel(): void
    {
        $admin = $this->userWithRole('super_admin');

        $this->actingAs($admin)->get('/admin')->assertSuccessful();
    }

    public function test_user_without_panel_permission_is_denied(): void
    {
        $masyarakat = $this->userWithRole('masyarakat');

        $this->actingAs($masyarakat)->get('/admin')->assertForbidden();
    }

    public function test_inactive_staff_is_denied_even_with_role(): void
    {
        $admin = $this->userWithRole('super_admin', ['is_active' => false]);

        $this->actingAs($admin)->get('/admin')->assertForbidden();
    }

    public function test_kasir_cannot_open_user_management_but_super_admin_can(): void
    {
        $kasir = $this->userWithRole('kasir_minimarket');
        $admin = $this->userWithRole('super_admin');

        $this->actingAs($kasir)->get('/admin/users')->assertForbidden();
        $this->actingAs($admin)->get('/admin/users')->assertSuccessful();
    }

    public function test_audit_log_and_login_history_are_read_only_for_auditor(): void
    {
        $auditor = $this->userWithRole('auditor');

        $this->actingAs($auditor)->get('/admin/audit-logs')->assertSuccessful();
        $this->actingAs($auditor)->get('/admin/login-histories')->assertSuccessful();
    }
}
