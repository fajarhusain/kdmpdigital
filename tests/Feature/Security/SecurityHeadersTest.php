<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_response_has_security_headers(): void
    {
        $this->seed(AccessSeeder::class);

        $response = $this->get('/');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
    }

    public function test_inactive_staff_cannot_reach_admin(): void
    {
        $this->seed(AccessSeeder::class);

        $user = User::factory()->create(['is_active' => false]);
        $user->assignRole('super_admin');

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }
}
