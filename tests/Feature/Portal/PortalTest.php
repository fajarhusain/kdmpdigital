<?php

namespace Tests\Feature\Portal;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Core\Services\PersonService;
use App\Modules\PublicPortal\Models\Announcement;
use App\Modules\PublicPortal\Models\Complaint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccessSeeder::class);
    }

    public function test_public_pages_render(): void
    {
        foreach (['/', '/profil', '/layanan', '/minimarket', '/lpg', '/pupuk', '/pengumuman', '/kontak', '/login', '/register'] as $page) {
            $this->get($page)->assertSuccessful();
        }
    }

    public function test_registration_creates_citizen_account(): void
    {
        $this->post('/register', [
            'name' => 'Warga Baru',
            'email' => 'warga.baru@example.test',
            'phone' => '081200000002',
            'password' => 'kata-sandi-panjang-123',
            'password_confirmation' => 'kata-sandi-panjang-123',
            'privacy_consent' => '1',
        ])->assertRedirect('/akun');

        $user = User::query()->where('email', 'warga.baru@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('masyarakat'));
        $this->assertNotSame('kata-sandi-panjang-123', $user->password);
        $this->assertNotNull($user->privacy_consented_at);
    }

    public function test_registration_requires_privacy_consent(): void
    {
        $this->post('/register', [
            'name' => 'Tanpa Persetujuan',
            'email' => 'tanpa.persetujuan@example.test',
            'password' => 'kata-sandi-panjang-123',
            'password_confirmation' => 'kata-sandi-panjang-123',
        ])->assertSessionHasErrors('privacy_consent');

        $this->assertDatabaseMissing('users', ['email' => 'tanpa.persetujuan@example.test']);
    }

    public function test_inactive_user_cannot_login_to_portal(): void
    {
        $user = User::factory()->create([
            'email' => 'nonaktif.portal@example.test',
            'password' => 'kata-sandi-panjang-123',
            'is_active' => false,
        ]);
        $user->assignRole('masyarakat');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'kata-sandi-panjang-123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_portal_login_is_rate_limited(): void
    {
        $user = User::factory()->create([
            'email' => 'rate.limit@example.test',
            'password' => 'kata-sandi-panjang-123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah']);
        }

        $response = $this->post('/login', ['email' => $user->email, 'password' => 'kata-sandi-panjang-123']);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_account_requires_login(): void
    {
        $this->get('/akun')->assertRedirect('/login');
    }

    public function test_account_shows_masked_identity_and_not_raw_nik(): void
    {
        $user = User::factory()->create();
        $user->assignRole('masyarakat');

        app(PersonService::class)->create([
            'nik' => '9999000000000601',
            'name' => 'Warga Akun',
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get('/akun');

        $response->assertSuccessful();
        $response->assertSee('9999********0601');
        $response->assertDontSee('9999000000000601');
    }

    public function test_complaint_is_stored_and_only_owner_can_view(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('masyarakat');
        $other = User::factory()->create();
        $other->assignRole('masyarakat');

        $this->actingAs($owner)->post('/akun/pengaduan', [
            'subject' => 'Lampu jalan mati',
            'message' => 'Mohon diperbaiki.',
        ])->assertRedirect();

        $complaint = Complaint::query()->firstOrFail();

        $this->assertMatchesRegularExpression('/^ADU-\d{8}-\d{4}$/', $complaint->ticket_number);
        $this->assertSame($owner->id, $complaint->user_id);

        $this->actingAs($owner)->get('/akun/pengaduan/'.$complaint->id)->assertSuccessful()->assertSee('Lampu jalan mati');
        $this->actingAs($other)->get('/akun/pengaduan/'.$complaint->id)->assertForbidden();
    }

    public function test_draft_announcement_is_not_public(): void
    {
        $announcement = Announcement::create([
            'title' => 'Draft internal',
            'body' => 'Belum boleh terbit.',
            'is_published' => false,
        ]);

        $this->get('/pengumuman/'.$announcement->id)->assertNotFound();
        $this->get('/pengumuman')->assertDontSee('Draft internal');
    }

    public function test_published_announcement_is_visible(): void
    {
        $announcement = Announcement::create([
            'title' => 'Kerja bakti',
            'body' => 'Sabtu pagi.',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);

        $this->get('/pengumuman/'.$announcement->id)->assertSuccessful()->assertSee('Kerja bakti');
    }
}
