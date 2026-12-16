<?php

namespace Tests\Feature\Core;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class LoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_filament_login_is_rate_limited_after_repeated_failures(): void
    {
        $this->seed(AccessSeeder::class);

        $user = User::factory()->create([
            'email' => 'kasir@example.test',
            'password' => 'password-yang-benar-123',
        ]);
        $user->assignRole('kasir_minimarket');

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            Livewire::test(Login::class)
                ->fillForm(['email' => $user->email, 'password' => 'salah-terus'])
                ->call('authenticate');
        }

        Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => 'password-yang-benar-123'])
            ->call('authenticate');

        $key = 'livewire-rate-limiter:'.sha1(Login::class.'|authenticate|'.request()->ip());

        $this->assertGuest();
        $this->assertTrue(RateLimiter::tooManyAttempts($key, 5));
    }
}
