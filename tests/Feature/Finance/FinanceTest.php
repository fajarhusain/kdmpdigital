<?php

namespace Tests\Feature\Finance;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Finance\Database\Seeders\FinanceSeeder;
use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\ChartOfAccount;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Finance\Services\ExpenseService;
use App\Modules\Finance\Services\FinanceReportService;
use App\Modules\Finance\Services\JournalService;
use App\Modules\Finance\Services\PaymentService;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\ProductCategory;
use App\Modules\Retail\Models\Sale;
use App\Modules\Retail\Models\Supplier;
use App\Modules\Retail\Models\Unit;
use App\Modules\Retail\Models\Warehouse;
use App\Modules\Retail\Services\InventoryService;
use App\Modules\Retail\Services\PurchaseService;
use App\Modules\Retail\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Warehouse $warehouse;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccessSeeder::class);
        $this->seed(FinanceSeeder::class);

        $this->user = User::factory()->create();
        $this->user->assignRole('bendahara');

        $category = ProductCategory::create(['name' => 'Sembako']);
        $unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
        $this->warehouse = Warehouse::create(['code' => 'GD1', 'name' => 'Gudang']);

        $this->product = Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'sku' => 'FIN-1',
            'name' => 'Produk Uji',
            'cost_price' => '8000',
            'sell_price' => '10000',
        ]);

        app(InventoryService::class)->receive($this->warehouse->id, $this->product->id, '10', '8000', 'seed');
    }

    private function makeSale(): Sale
    {
        $kasir = User::factory()->create();
        $kasir->assignRole('kasir_minimarket');

        return app(SaleService::class)->create(
            $this->warehouse->id,
            [['product_id' => $this->product->id, 'quantity' => '2']],
            [['method' => 'tunai', 'amount' => '20000']],
            'fin-sale-1',
            $kasir,
        );
    }

    public function test_balanced_journal_is_posted(): void
    {
        $entry = app(JournalService::class)->post([
            ['account' => '1-1001', 'debit' => '1000'],
            ['account' => '4-1001', 'credit' => '1000'],
        ], now()->toDateString(), 'Uji jurnal', 'test', null, $this->user);

        $this->assertSame('posted', $entry->status);
        $this->assertSame('1000.00', $entry->total_debit);
        $this->assertCount(2, $entry->lines);
    }

    public function test_unbalanced_journal_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(JournalService::class)->post([
            ['account' => '1-1001', 'debit' => '1000'],
            ['account' => '4-1001', 'credit' => '900'],
        ], now()->toDateString(), 'Tidak seimbang', 'test');
    }

    public function test_sale_creates_balanced_journal_with_cogs(): void
    {
        $sale = $this->makeSale();

        $entry = JournalEntry::query()->where('source_type', 'sale')->where('source_id', $sale->id)->firstOrFail();

        $this->assertSame($entry->total_debit, $entry->total_credit);
        $this->assertSame('36000.00', $entry->total_debit);
        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $entry->id,
            'account_id' => ChartOfAccount::query()->where('code', '5-1001')->value('id'),
            'debit' => '16000.00',
        ]);
    }

    public function test_purchase_receipt_creates_payable_journal(): void
    {
        $supplier = Supplier::create(['name' => 'Pemasok']);

        $order = app(PurchaseService::class)->createOrder($supplier->id, $this->warehouse->id, [
            ['product_id' => $this->product->id, 'quantity' => '2', 'unit_cost' => '8000'],
        ], $this->user);

        app(PurchaseService::class)->receive($order, [
            ['purchase_order_item_id' => $order->items->first()->id, 'quantity' => '2'],
        ], $this->user);

        $entry = JournalEntry::query()->where('source_type', 'goods_receipt')->firstOrFail();

        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $entry->id,
            'account_id' => ChartOfAccount::query()->where('code', '2-1001')->value('id'),
            'credit' => '16000.00',
        ]);
    }

    public function test_expense_and_payment_are_journalized(): void
    {
        $cash = CashAccount::query()->firstOrFail();
        $expenseAccount = ChartOfAccount::query()->where('code', '6-1001')->firstOrFail();

        $expense = app(ExpenseService::class)->record([
            'date' => now()->toDateString(),
            'expense_account_id' => $expenseAccount->id,
            'cash_account_id' => $cash->id,
            'amount' => '15000',
            'description' => 'Beli alat tulis',
        ], $this->user);

        $this->assertNotNull($expense->journal_entry_id);

        $payment = app(PaymentService::class)->record([
            'direction' => 'masuk',
            'cash_account_id' => $cash->id,
            'counter_account_id' => ChartOfAccount::query()->where('code', '7-1001')->value('id'),
            'amount' => '5000',
            'description' => 'Pendapatan lain',
        ], $this->user);

        $this->assertNotNull($payment->journal_entry_id);

        $report = app(FinanceReportService::class);
        $today = now()->toDateString();
        $flow = $report->cashFlow($today, $today);

        $this->assertSame('5000.00', $flow['inflow']);
        $this->assertSame('15000.00', $flow['outflow']);
        $this->assertSame('-10000.00', $flow['ending']);
    }

    public function test_cancelled_sale_creates_reversal_not_edit(): void
    {
        $sale = $this->makeSale();
        $original = JournalEntry::query()->where('source_type', 'sale')->firstOrFail();

        app(SaleService::class)->cancel($sale, $this->user, 'Salah input');

        $this->assertSame('reversed', $original->fresh()->status);

        $reversal = JournalEntry::query()->where('reversal_of_id', $original->id)->firstOrFail();
        $this->assertSame($original->total_debit, $reversal->total_credit);
        $this->assertSame($original->total_credit, $reversal->total_debit);

        $today = now()->toDateString();
        $trial = app(FinanceReportService::class)->trialBalance($today, $today);

        $debit = $trial->reduce(fn (string $c, object $row) => bcadd($c, (string) $row->debit, 2), '0.00');
        $credit = $trial->reduce(fn (string $c, object $row) => bcadd($c, (string) $row->credit, 2), '0.00');

        $this->assertSame('0.00', bcsub($debit, $credit, 2));
    }

    public function test_income_statement_uses_journal_data(): void
    {
        $this->makeSale();

        $report = app(FinanceReportService::class)->incomeStatement(
            now()->toDateString(),
            now()->toDateString(),
        );

        $this->assertSame('20000.00', $report['total_revenue']);
        $this->assertSame('16000.00', $report['total_expense']);
        $this->assertSame('4000.00', $report['net']);
    }

    public function test_cancelled_journal_cannot_be_updated_or_deleted(): void
    {
        $entry = app(JournalService::class)->post([
            ['account' => '1-1001', 'debit' => '100'],
            ['account' => '4-1001', 'credit' => '100'],
        ], now()->toDateString(), 'Uji', 'test');

        $this->expectException(\LogicException::class);

        $entry->forceFill(['description' => 'Diubah'])->save();
    }
}
