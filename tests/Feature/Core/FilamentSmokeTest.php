<?php

namespace Tests\Feature\Core;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Core\Services\FamilyService;
use App\Modules\Core\Services\PersonService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_pages_render_without_errors(): void
    {
        $this->seed(AccessSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $person = app(PersonService::class)->create([
            'nik' => '9999000000000010',
            'name' => 'Warga Uji Halaman',
        ]);
        app(FamilyService::class)->create(['kk_number' => '9999000000000011', 'head_person_id' => $person->id]);

        $pages = [
            '/admin',
            '/admin/users',
            '/admin/users/create',
            '/admin/business-units',
            '/admin/people',
            '/admin/people/create',
            '/admin/people/'.$person->id.'/edit',
            '/admin/families',
            '/admin/families/create',
            '/admin/audit-logs',
            '/admin/login-histories',
            '/admin/profile',
        ];

        foreach ($pages as $page) {
            $this->actingAs($admin)
                ->get($page)
                ->assertSuccessful();
        }
    }
}
