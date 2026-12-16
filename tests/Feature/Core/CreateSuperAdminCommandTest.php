<?php

namespace Tests\Feature\Core;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateSuperAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_a_super_admin_without_default_password(): void
    {
        $this->seed(AccessSeeder::class);

        $this->artisan('kdmp:create-super-admin')
            ->expectsQuestion('Nama lengkap', 'Pengurus Koperasi')
            ->expectsQuestion('Alamat email', 'pengurus@example.test')
            ->expectsQuestion('Password (minimal 12 karakter, tidak ditampilkan)', 'kata-sandi-panjang-123')
            ->expectsQuestion('Ulangi password', 'kata-sandi-panjang-123')
            ->assertSuccessful();

        $user = User::query()->where('email', 'pengurus@example.test')->firstOrFail();

        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasRole('super_admin'));
        $this->assertNotSame('kata-sandi-panjang-123', $user->password);
    }

    public function test_command_rejects_short_password_and_duplicate_email(): void
    {
        $this->seed(AccessSeeder::class);

        User::factory()->create(['email' => 'sudah@example.test']);

        $this->artisan('kdmp:create-super-admin')
            ->expectsQuestion('Nama lengkap', 'Pengurus Kedua')
            ->expectsQuestion('Alamat email', 'sudah@example.test')
            ->expectsQuestion('Password (minimal 12 karakter, tidak ditampilkan)', 'pendek')
            ->expectsQuestion('Ulangi password', 'pendek')
            ->assertFailed();

        $this->assertSame(1, User::query()->count());
    }
}
