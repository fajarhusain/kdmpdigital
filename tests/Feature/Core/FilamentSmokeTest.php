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
            '/admin/product-categories',
            '/admin/products',
            '/admin/products/create',
            '/admin/units',
            '/admin/suppliers',
            '/admin/warehouses',
            '/admin/purchase-orders',
            '/admin/purchase-orders/create',
            '/admin/stock-balances',
            '/admin/sales',
            '/admin/pos-page',
            '/admin/retail-report-page',
            '/admin/stock-movements',
            '/admin/lpg-registrations',
            '/admin/lpg-registrations/create',
            '/admin/lpg-quota-policies',
            '/admin/lpg-quota-policies/create',
            '/admin/lpg-products',
            '/admin/lpg-products/create',
            '/admin/lpg-distributions',
            '/admin/lpg-report-page',
            '/admin/farmers',
            '/admin/farmers/create',
            '/admin/fertilizers',
            '/admin/fertilizers/create',
            '/admin/farmer-allocations',
            '/admin/fertilizer-distributions',
            '/admin/fertilizer-import-page',
            '/admin/fertilizer-report-page',
            '/admin/announcements',
            '/admin/announcements/create',
            '/admin/complaints',
            '/admin/chart-of-accounts',
            '/admin/chart-of-accounts/create',
            '/admin/cash-accounts',
            '/admin/journal-entries',
            '/admin/expenses',
            '/admin/expenses/create',
            '/admin/payments',
            '/admin/payments/create',
            '/admin/finance-report-page',
            '/admin/lpg-report-page',
        ];

        foreach ($pages as $page) {
            $this->actingAs($admin)
                ->get($page)
                ->assertSuccessful();
        }
    }
}
