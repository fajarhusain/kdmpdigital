<?php

namespace App\Modules\Retail\Services;

use App\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Retail\Events\SaleCancelled;
use App\Modules\Retail\Events\SaleCompleted;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\Sale;
use App\Modules\Retail\Models\SaleItem;
use App\Modules\Retail\Models\SalePayment;
use App\Modules\Retail\Models\StockBalance;
use App\Modules\Retail\Models\StockMovement;
use App\Modules\Retail\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Transaksi penjualan POS.
 * - Harga & diskon divalidasi di server (nilai dari browser tidak dipercaya).
 * - Stok dikunci dan dikurangi dalam satu transaksi database.
 * - idempotency_key unik mencegah transaksi ganda.
 */
class SaleService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  list<array{product_id:int, quantity:string|float|int}>  $items
     * @param  list<array{method:string, amount:string|float|int, reference?:string|null}>  $payments
     */
    public function create(
        int $warehouseId,
        array $items,
        array $payments,
        string $idempotencyKey,
        User $cashier,
        string $discountTotal = '0',
        ?string $notes = null,
        bool $discountApproved = false,
    ): Sale {
        $discountTotal = $this->normalizeAmount($discountTotal);

        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Keranjang kosong.']);
        }

        if ($payments === []) {
            throw ValidationException::withMessages(['payments' => 'Pembayaran belum diisi.']);
        }

        $existing = Sale::query()->where('idempotency_key', $idempotencyKey)->first();

        if ($existing !== null) {
            return $existing;
        }

        $discountCents = Money::toCents($discountTotal);

        if ($discountCents < 0) {
            throw ValidationException::withMessages(['discount_total' => 'Diskon tidak boleh negatif.']);
        }

        if ($discountCents > 0 && ! $discountApproved && ! $cashier->can('retail.discount.approve')) {
            throw ValidationException::withMessages([
                'discount_total' => 'Diskon memerlukan otorisasi supervisor.',
            ]);
        }

        $sale = DB::transaction(function () use ($warehouseId, $items, $payments, $idempotencyKey, $cashier, $discountCents, $notes): Sale {
            $normalized = $this->normalizeItems($items);

            $productIds = array_column($normalized, 'product_id');
            $balances = StockBalance::query()
                ->where('warehouse_id', $warehouseId)
                ->whereIn('product_id', $productIds)
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->where('is_active', true)
                ->get()
                ->keyBy('id');

            $subtotalCents = 0;
            $lineData = [];

            foreach ($normalized as $line) {
                $product = $products->get($line['product_id']);

                if ($product === null) {
                    throw ValidationException::withMessages(['items' => 'Produk tidak ditemukan atau tidak aktif.']);
                }

                $balance = $balances->get($product->getKey());

                if ($balance === null || bccomp((string) $balance->quantity, $line['quantity'], 3) < 0) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->name} tidak mencukupi.",
                    ]);
                }

                $unitPriceCents = Money::toCents($product->sell_price);
                $lineSubtotal = Money::multiplyCents($unitPriceCents, $line['quantity']);
                $subtotalCents += $lineSubtotal;

                $lineData[] = [
                    'product' => $product,
                    'quantity' => $line['quantity'],
                    'unit_price' => Money::fromCents($unitPriceCents),
                    'unit_price_cents' => $unitPriceCents,
                    'cost_price' => (string) $product->cost_price,
                    'subtotal' => Money::fromCents($lineSubtotal),
                ];
            }

            $totalCents = $subtotalCents - $discountCents;

            if ($totalCents < 0) {
                throw ValidationException::withMessages(['discount_total' => 'Diskon melebihi subtotal.']);
            }

            $paidCents = 0;
            $paymentRows = [];

            foreach ($payments as $payment) {
                $method = $payment['method'] ?? null;

                if (! in_array($method, ['tunai', 'non_tunai'], true)) {
                    throw ValidationException::withMessages(['payments' => 'Metode pembayaran tidak dikenal.']);
                }

                $amountCents = Money::toCents($payment['amount'] ?? 0);

                if ($amountCents <= 0) {
                    throw ValidationException::withMessages(['payments' => 'Nominal pembayaran harus lebih besar dari nol.']);
                }

                $paidCents += $amountCents;
                $paymentRows[] = [
                    'method' => $method,
                    'amount' => Money::fromCents($amountCents),
                    'reference' => $payment['reference'] ?? null,
                ];
            }

            if ($paidCents < $totalCents) {
                throw ValidationException::withMessages(['payments' => 'Pembayaran kurang dari total belanja.']);
            }

            $changeCents = $paidCents - $totalCents;

            $sale = Sale::create([
                'number' => 'TMP-'.uniqid(),
                'idempotency_key' => $idempotencyKey,
                'warehouse_id' => $warehouseId,
                'status' => 'selesai',
                'subtotal' => Money::fromCents($subtotalCents),
                'discount_total' => Money::fromCents($discountCents),
                'total' => Money::fromCents($totalCents),
                'paid_total' => Money::fromCents($paidCents),
                'change_total' => Money::fromCents($changeCents),
                'notes' => $notes,
                'cashier_id' => $cashier->getKey(),
                'sold_at' => now(),
            ]);

            $sale->forceFill([
                'number' => 'SALE-'.$sale->sold_at->format('Ymd').'-'.str_pad((string) $sale->getKey(), 5, '0', STR_PAD_LEFT),
            ])->save();

            foreach ($lineData as $line) {
                SaleItem::create([
                    'sale_id' => $sale->getKey(),
                    'product_id' => $line['product']->getKey(),
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'cost_price' => $line['cost_price'],
                    'discount' => 0,
                    'subtotal' => $line['subtotal'],
                ]);

                $balance = $balances->get($line['product']->getKey());
                $newQuantity = bcsub((string) $balance->quantity, $line['quantity'], 3);
                $balance->forceFill(['quantity' => $newQuantity])->save();

                StockMovement::create([
                    'warehouse_id' => $warehouseId,
                    'product_id' => $line['product']->getKey(),
                    'type' => 'keluar',
                    'quantity' => $line['quantity'],
                    'balance_after' => $newQuantity,
                    'reference_type' => 'sale',
                    'reference_id' => $sale->getKey(),
                    'created_by' => $cashier->getKey(),
                ]);
            }

            foreach ($paymentRows as $row) {
                SalePayment::create($row + ['sale_id' => $sale->getKey()]);
            }

            $this->audit->log('sale.created', $sale, [], [
                'number' => $sale->number,
                'total' => $sale->total,
                'items' => count($lineData),
            ], 'Penjualan POS', $cashier->getKey());

            return $sale->fresh(['items', 'payments']);
        });

        SaleCompleted::dispatch($sale);

        return $sale;
    }

    public function cancel(Sale $sale, User $user, string $reason): Sale
    {
        if ($sale->status !== 'selesai') {
            throw ValidationException::withMessages(['sale' => 'Hanya penjualan selesai yang dapat dibatalkan.']);
        }

        $cancelled = DB::transaction(function () use ($sale, $user, $reason): Sale {
            foreach ($sale->items()->with('product')->get() as $item) {
                $balance = StockBalance::query()
                    ->where('warehouse_id', $sale->warehouse_id)
                    ->where('product_id', $item->product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $newQuantity = bcadd((string) $balance->quantity, (string) $item->quantity, 3);
                $balance->forceFill(['quantity' => $newQuantity])->save();

                StockMovement::create([
                    'warehouse_id' => $sale->warehouse_id,
                    'product_id' => $item->product_id,
                    'type' => 'masuk',
                    'quantity' => $item->quantity,
                    'balance_after' => $newQuantity,
                    'reference_type' => 'sale_cancel',
                    'reference_id' => $sale->getKey(),
                    'notes' => $reason,
                    'created_by' => $user->getKey(),
                ]);
            }

            $sale->forceFill(['status' => 'dibatalkan', 'notes' => trim((string) $sale->notes.' | Batal: '.$reason)])->save();

            $this->audit->log('sale.cancelled', $sale, [], ['reason' => $reason], 'Penjualan dibatalkan', $user->getKey());

            return $sale->fresh();
        });

        SaleCancelled::dispatch($cancelled, $reason);

        return $cancelled;
    }

    /**
     * @param  list<array{product_id:int, quantity:mixed}>  $items
     * @return list<array{product_id:int, quantity:string}>
     */
    private function normalizeItems(array $items): array
    {
        $normalized = [];

        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $quantity = $this->normalizeQuantity($item['quantity'] ?? 0);

            if ($productId <= 0 || bccomp($quantity, '0', 3) <= 0) {
                throw ValidationException::withMessages(['items' => 'Baris keranjang tidak valid.']);
            }

            $normalized[] = ['product_id' => $productId, 'quantity' => $quantity];
        }

        return $normalized;
    }

    private function normalizeQuantity(mixed $value): string
    {
        $quantity = trim((string) $value);

        if ($quantity === '' || ! is_numeric($quantity)) {
            throw ValidationException::withMessages(['items' => 'Jumlah tidak valid.']);
        }

        return bcadd($quantity, '0', 3);
    }

    private function normalizeAmount(string|float|int|null $value): string
    {
        $amount = trim((string) ($value ?? '0'));

        if ($amount === '' || ! is_numeric($amount)) {
            throw ValidationException::withMessages(['discount_total' => 'Nominal tidak valid.']);
        }

        return bcadd($amount, '0', 2);
    }
}
