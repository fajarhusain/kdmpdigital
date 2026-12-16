<?php

namespace Tests\Feature\Retail;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Finance\Database\Seeders\FinanceSeeder;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\ProductCategory;
use App\Modules\Retail\Models\Sale;
use App\Modules\Retail\Models\StockBalance;
use App\Modules\Retail\Models\Supplier;
use App\Modules\Retail\Models\Unit;
use App\Modules\Retail\Models\Warehouse;
use App\Modules\Retail\Services\InventoryService;
use App\Modules\Retail\Services\PurchaseService;
use App\Modules\Retail\Services\RetailReportService;
use App\Modules\Retail\Services\SaleService;
use App\Modules\Retail\Services\SalesReturnService;
use App\Modules\Retail\Services\StockOpnameService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RetailInventoryTest extends TestCase
{
    use RefreshDatabase;

    private Warehouse $warehouse;

    private Product $product;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccessSeeder::class);
        $this->seed(FinanceSeeder::class);

        $category = ProductCategory::create(['name' => 'Sembako']);
        $unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $this->warehouse = Warehouse::create(['code' => 'GD1', 'name' => 'Gudang Utama']);

        $this->product = Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'sku' => 'BRG-001',
            'barcode' => '8999999000011',
            'name' => 'Beras 1 kg',
            'cost_price' => '10000.00',
            'sell_price' => '12000.00',
            'minimum_stock' => '5',
        ]);

        app(InventoryService::class)->receive($this->warehouse->id, $this->product->id, '10', '10000', 'test', null, null);

        $this->kasir = User::factory()->create();
        $this->kasir->assignRole('kasir_minimarket');
    }

    private function sell(string $quantity = '2', string $key = 'test-key', string $paid = '30000', string $discount = '0'): Sale
    {
        return app(SaleService::class)->create(
            $this->warehouse->id,
            [['product_id' => $this->product->id, 'quantity' => $quantity]],
            [['method' => 'tunai', 'amount' => $paid]],
            $key,
            $this->kasir,
            $discount,
        );
    }

    public function test_sale_reduces_stock_and_records_payment(): void
    {
        $sale = $this->sell();

        $this->assertSame('selesai', $sale->status);
        $this->assertSame('24000.00', $sale->total);
        $this->assertSame('6000.00', $sale->change_total);
        $this->assertSame('12000.00', $sale->items->first()->unit_price);
        $this->assertSame('10000.00', $sale->items->first()->cost_price);
        $this->assertSame('8.000', StockBalance::query()->first()->quantity);
        $this->assertDatabaseHas('sale_payments', ['sale_id' => $sale->id, 'method' => 'tunai', 'amount' => '30000.00']);
    }

    public function test_stock_cannot_go_negative(): void
    {
        try {
            $this->sell('11', 'oversell', '200000');
            $this->fail('Penjualan melebihi stok seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertSame('10.000', StockBalance::query()->first()->quantity);
            $this->assertSame(0, Sale::query()->count());
        }
    }

    public function test_idempotency_key_prevents_double_sale(): void
    {
        $first = $this->sell('1', 'sama');
        $second = $this->sell('1', 'sama');

        $this->assertTrue($first->is($second));
        $this->assertSame(1, Sale::query()->count());
        $this->assertSame('9.000', StockBalance::query()->first()->quantity);
    }

    public function test_discount_requires_supervisor_permission(): void
    {
        $this->expectException(ValidationException::class);

        $this->sell('1', 'diskon', '20000', '5000');
    }

    public function test_supervisor_can_give_discount(): void
    {
        $manager = User::factory()->create();
        $manager->assignRole('manajer_gerai');

        $sale = app(SaleService::class)->create(
            $this->warehouse->id,
            [['product_id' => $this->product->id, 'quantity' => '2']],
            [['method' => 'tunai', 'amount' => '20000']],
            'diskon-ok',
            $manager,
            '4000',
        );

        $this->assertSame('20000.00', $sale->total);
        $this->assertSame('0.00', $sale->change_total);
    }

    public function test_return_restores_stock_and_updates_sale(): void
    {
        $sale = $this->sell('2', 'retur');
        $item = $sale->items->first();

        app(SalesReturnService::class)->create($sale, [
            ['sale_item_id' => $item->id, 'quantity' => '1'],
        ], 'Barang rusak', $this->kasir);

        $this->assertSame('9.000', StockBalance::query()->first()->quantity);
        $this->assertSame('retur_sebagian', $sale->fresh()->status);
        $this->assertSame('1.000', $item->fresh()->returned_quantity);

        $this->expectException(ValidationException::class);
        app(SalesReturnService::class)->create($sale->fresh(), [
            ['sale_item_id' => $item->id, 'quantity' => '2'],
        ], 'Kelebihan', $this->kasir);
    }

    public function test_purchase_receipt_increases_stock_and_updates_status(): void
    {
        $supplier = Supplier::create(['name' => 'Pemasok Beras']);

        $order = app(PurchaseService::class)->createOrder($supplier->id, $this->warehouse->id, [
            ['product_id' => $this->product->id, 'quantity' => '5', 'unit_cost' => '10500'],
        ], $this->kasir);

        app(PurchaseService::class)->receive($order, [
            ['purchase_order_item_id' => $order->items->first()->id, 'quantity' => '3'],
        ], $this->kasir);

        $this->assertSame('13.000', StockBalance::query()->first()->quantity);
        $this->assertSame('diterima_sebagian', $order->fresh()->status);

        app(PurchaseService::class)->receive($order->fresh(), [
            ['purchase_order_item_id' => $order->items->first()->id, 'quantity' => '2'],
        ], $this->kasir);

        $this->assertSame('15.000', StockBalance::query()->first()->quantity);
        $this->assertSame('diterima', $order->fresh()->status);
    }

    public function test_transfer_and_opname_adjust_stock_with_audit_trail(): void
    {
        $second = Warehouse::create(['code' => 'GD2', 'name' => 'Gudang Cabang']);

        app(InventoryService::class)->transfer($this->warehouse->id, $second->id, $this->product->id, '4', $this->kasir->id);

        $this->assertSame('6.000', StockBalance::query()->where('warehouse_id', $this->warehouse->id)->first()->quantity);
        $this->assertSame('4.000', StockBalance::query()->where('warehouse_id', $second->id)->first()->quantity);

        $opname = app(StockOpnameService::class)->create($this->warehouse->id, [
            ['product_id' => $this->product->id, 'counted_quantity' => '5'],
        ], $this->kasir);

        app(StockOpnameService::class)->finalize($opname, $this->kasir);

        $this->assertSame('5.000', StockBalance::query()->where('warehouse_id', $this->warehouse->id)->first()->quantity);
        $this->assertDatabaseHas('stock_movements', ['type' => 'opname', 'quantity' => '-1.000']);
    }

    public function test_purchase_return_reduces_stock_and_is_recorded(): void
    {
        $supplier = Supplier::create(['name' => 'Pemasok Beras']);

        $order = app(PurchaseService::class)->createOrder($supplier->id, $this->warehouse->id, [
            ['product_id' => $this->product->id, 'quantity' => '5', 'unit_cost' => '10500'],
        ], $this->kasir);

        app(PurchaseService::class)->receive($order, [
            ['purchase_order_item_id' => $order->items->first()->id, 'quantity' => '5'],
        ], $this->kasir);

        $this->assertSame('15.000', StockBalance::query()->first()->quantity);

        $return = app(PurchaseService::class)->returnToSupplier($order->fresh(), [
            ['product_id' => $this->product->id, 'quantity' => '2', 'unit_cost' => '10500'],
        ], 'Barang rusak dari pemasok', $this->kasir);

        $this->assertSame('13.000', StockBalance::query()->first()->quantity);
        $this->assertSame('21000.00', $return->total);
        $this->assertDatabaseHas('stock_movements', ['type' => 'keluar', 'reference_type' => 'purchase_return']);
    }

    public function test_reports_are_computed_from_transactions(): void
    {
        $this->sell('2', 'laporan');

        $reports = app(RetailReportService::class);
        $today = now()->toDateString();

        $daily = $reports->dailySales($today, $today);
        $this->assertSame(1, (int) $daily->first()->jumlah_transaksi);
        $this->assertSame('24000.00', (string) $daily->first()->total);

        $profit = $reports->grossProfit($today, $today)->first();
        $this->assertSame('4000.00', bcsub((string) $profit->omzet, (string) $profit->hpp, 2));

        $this->assertSame(1, $reports->topProducts($today, $today)->count());
    }

    public function test_cancel_restores_stock_and_is_audited(): void
    {
        $sale = $this->sell('3', 'batal', '40000');

        app(SaleService::class)->cancel($sale, $this->kasir, 'Salah input');

        $this->assertSame('10.000', StockBalance::query()->first()->quantity);
        $this->assertSame('dibatalkan', $sale->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['event' => 'sale.cancelled']);
    }
}
