<?php

namespace Tests\Feature\Retail;

use App\Filament\Pages\PosPage;
use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Finance\Database\Seeders\FinanceSeeder;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\ProductCategory;
use App\Modules\Retail\Models\Sale;
use App\Modules\Retail\Models\Unit;
use App\Modules\Retail\Models\Warehouse;
use App\Modules\Retail\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_complete_a_sale_through_the_pos_page(): void
    {
        $this->seed(AccessSeeder::class);
        $this->seed(FinanceSeeder::class);

        $warehouse = Warehouse::create(['code' => 'GD1', 'name' => 'Gudang Utama']);
        $category = ProductCategory::create(['name' => 'Sembako']);
        $unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
        $product = Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'sku' => 'POS-1',
            'name' => 'Gula 1 kg',
            'cost_price' => '12000',
            'sell_price' => '15000',
        ]);

        app(InventoryService::class)->receive($warehouse->id, $product->id, '5', '12000', 'seed');

        $kasir = User::factory()->create();
        $kasir->assignRole('kasir_minimarket');
        $this->actingAs($kasir);

        Livewire::test(PosPage::class)
            ->call('addProduct', $product->id)
            ->set('paid', '20000')
            ->call('checkout')
            ->assertHasNoErrors();

        $sale = Sale::query()->firstOrFail();

        $this->assertSame('15000.00', $sale->total);
        $this->assertSame('5000.00', $sale->change_total);
        $this->assertSame(1, $sale->items()->count());
        $this->assertSame('4.000', (string) $product->balances()->first()->quantity);

        $this->actingAs($kasir)
            ->get(route('retail.receipt', $sale))
            ->assertSuccessful()
            ->assertSee('KDMP DIGITAL')
            ->assertSee($sale->number);
    }

    public function test_user_without_permission_cannot_open_pos_or_receipt(): void
    {
        $this->seed(AccessSeeder::class);

        $masyarakat = User::factory()->create();
        $masyarakat->assignRole('masyarakat');

        $this->actingAs($masyarakat)->get('/admin/pos-page')->assertForbidden();
    }
}
