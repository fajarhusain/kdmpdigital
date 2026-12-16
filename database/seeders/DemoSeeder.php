<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Core\Models\Setting;
use App\Modules\Core\Services\FamilyService;
use App\Modules\Core\Services\PersonService;
use App\Modules\Fertilizer\Models\Farmer;
use App\Modules\Fertilizer\Models\Fertilizer;
use App\Modules\LPG\Database\Seeders\LpgSeeder;
use App\Modules\LPG\Models\LpgProduct;
use App\Modules\LPG\Services\DistributionService;
use App\Modules\LPG\Services\LpgStockService;
use App\Modules\LPG\Services\RegistrationService;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\ProductCategory;
use App\Modules\Retail\Models\Unit;
use App\Modules\Retail\Models\Warehouse;
use App\Modules\Retail\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data DEMONSTRASI berlabel SIMULASI. Tidak dijalankan otomatis di produksi
 * dan tidak boleh dipakai sebagai data operasional nyata.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoSeeder tidak dijalankan di produksi.');

            return;
        }

        $this->call(AccessSeeder::class);
        $this->call(LpgSeeder::class);

        $admin = User::query()->whereHas('roles', fn ($query) => $query->where('name', 'admin_koperasi'))->first()
            ?? User::factory()->create(['name' => '[SIMULASI] Admin Demo', 'email' => 'demo.admin@example.test']);
        $admin->assignRole('admin_koperasi');

        $kasir = User::factory()->create(['name' => '[SIMULASI] Kasir Demo', 'email' => 'demo.kasir@example.test']);
        $kasir->assignRole('kasir_minimarket');

        $category = ProductCategory::query()->firstOrCreate(['name' => '[SIMULASI] Sembako'], ['is_active' => true]);
        $unit = Unit::query()->firstOrCreate(['name' => 'Pcs'], ['symbol' => 'pcs']);
        $warehouse = Warehouse::query()->firstOrCreate(['code' => 'SIM-01'], ['name' => '[SIMULASI] Gudang Demo']);

        $products = [
            ['SIM-BERAS', '[SIMULASI] Beras 1 kg', '12000', '15000'],
            ['SIM-GULA', '[SIMULASI] Gula 1 kg', '14000', '17000'],
        ];

        foreach ($products as [$sku, $name, $cost, $price]) {
            $product = Product::query()->firstOrCreate(
                ['sku' => $sku],
                ['category_id' => $category->id, 'unit_id' => $unit->id, 'name' => $name, 'cost_price' => $cost, 'sell_price' => $price, 'minimum_stock' => 5],
            );

            app(InventoryService::class)->receive($warehouse->id, $product->id, '20', $cost, 'demo_seeder', null, $kasir->id);
        }

        $person = app(PersonService::class)->findByNik('9999000099990001')
            ?? app(PersonService::class)->create([
                'nik' => '9999000099990001',
                'name' => '[SIMULASI] Warga Demo',
                'phone' => '081200000009',
                'address' => 'Alamat simulasi',
            ], $admin);

        app(FamilyService::class)->findByKk('9999000099990002')
            ?? app(FamilyService::class)->create(['kk_number' => '9999000099990002', 'head_person_id' => $person->id, 'address' => 'Alamat simulasi'], $admin->id);

        $registration = app(RegistrationService::class)->register([
            'nik' => '9999000099990001',
            'kk_number' => '9999000099990002',
            'name' => '[SIMULASI] Warga Demo',
            'address' => 'Alamat simulasi',
        ], $admin);

        app(RegistrationService::class)->verify($registration, $admin);

        $lpg = LpgProduct::query()->firstOrFail();
        app(LpgStockService::class)->receive($lpg, 20, $admin);
        app(DistributionService::class)->distribute($registration->fresh(), $lpg, 1, 'demo-'.Str::uuid(), $admin, 'Data SIMULASI');

        Fertilizer::query()->firstOrCreate(
            ['name' => '[SIMULASI] Urea'],
            ['unit' => 'kg', 'price' => 2500, 'cost_price' => 2000, 'is_active' => true],
        );

        Farmer::query()->firstOrCreate(
            ['person_id' => $person->id],
            ['verification_status' => 'menunggu', 'phone' => $person->phone],
        );

        Setting::query()->updateOrCreate(
            ['group' => 'demo', 'key' => 'active'],
            ['value' => '1', 'type' => 'bool', 'description' => 'Data SIMULASI aktif', 'is_public' => true],
        );
    }
}
