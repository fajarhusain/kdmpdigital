<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Core\Services\PersonService;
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
        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
    }

    public function test_admin_panel_uses_relaxed_csp_for_filament(): void
    {
        $response = $this->get('/admin/login');

        $csp = (string) $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('unsafe-eval', $csp);
    }

    public function test_nik_can_only_be_revealed_with_permission_and_is_audited(): void
    {
        $this->seed(AccessSeeder::class);

        $person = app(PersonService::class)->create([
            'nik' => '9999000000000701',
            'name' => 'Warga NIK',
        ]);

        $verifier = User::factory()->create();
        $verifier->assignRole('petugas_verifikasi');

        $kasir = User::factory()->create();
        $kasir->assignRole('kasir_minimarket');

        $response = $this->actingAs($verifier)->get(route('people.nik', $person));

        $response->assertSuccessful()->assertSee('9999000000000701');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $this->assertDatabaseHas('audit_logs', ['event' => 'person.nik.viewed', 'auditable_id' => $person->id]);

        $this->actingAs($kasir)->get(route('people.nik', $person))->assertForbidden();
    }

    public function test_inactive_staff_cannot_reach_admin(): void
    {
        $this->seed(AccessSeeder::class);

        $user = User::factory()->create(['is_active' => false]);
        $user->assignRole('super_admin');

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }
}
