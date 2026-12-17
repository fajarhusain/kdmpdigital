<?php

namespace Tests\Feature\Portal;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_flow_changes_password(): void
    {
        $this->seed(AccessSeeder::class);

        $user = User::factory()->create([
            'email' => 'reset@example.test',
            'password' => 'password-lama-123',
        ]);
        $user->assignRole('masyarakat');

        $this->get('/lupa-password')->assertSuccessful();
        $this->post('/lupa-password', ['email' => $user->email])->assertSessionHasNoErrors();

        $token = Password::broker()->createToken($user);

        $this->get('/reset-password/'.$token)->assertSuccessful();
        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'password-baru-panjang-123',
            'password_confirmation' => 'password-baru-panjang-123',
        ])->assertRedirect('/akun');

        $this->assertTrue(Hash::check('password-baru-panjang-123', $user->fresh()->password));
    }

    public function test_short_password_on_reset_is_rejected(): void
    {
        $this->seed(AccessSeeder::class);

        $user = User::factory()->create(['email' => 'reset2@example.test']);
        $token = Password::broker()->createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('password');
    }

    public function test_filament_password_reset_page_is_available(): void
    {
        $this->get('/admin/password-reset/request')->assertSuccessful();
    }
}
