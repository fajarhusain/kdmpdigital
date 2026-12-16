<?php

namespace App\Modules\Retail\Services;

use App\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Retail\Models\Sale;
use App\Modules\Retail\Models\SaleItem;
use App\Modules\Retail\Models\SalesReturn;
use App\Modules\Retail\Models\SalesReturnItem;
use App\Modules\Retail\Models\StockBalance;
use App\Modules\Retail\Models\StockMovement;
use App\Modules\Retail\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesReturnService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  list<array{sale_item_id:int, quantity:mixed}>  $items
     */
    public function create(Sale $sale, array $items, string $reason, User $user): SalesReturn
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan retur wajib diisi.']);
        }

        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Tidak ada barang yang diretur.']);
        }

        return DB::transaction(function () use ($sale, $items, $reason, $user): SalesReturn {
            $sale = Sale::query()->whereKey($sale->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($sale->status, ['selesai', 'retur_sebagian'], true)) {
                throw ValidationException::withMessages(['sale' => 'Penjualan ini tidak dapat diretur.']);
            }

            $return = SalesReturn::create([
                'number' => 'TMP-'.uniqid(),
                'sale_id' => $sale->getKey(),
                'total' => 0,
                'reason' => $reason,
                'created_by' => $user->getKey(),
            ]);

            $return->forceFill([
                'number' => 'RET-'.$sale->sold_at->format('Ymd').'-'.str_pad((string) $return->getKey(), 5, '0', STR_PAD_LEFT),
            ])->save();

            $totalCents = 0;

            foreach ($items as $row) {
                $saleItem = SaleItem::query()->whereKey((int) ($row['sale_item_id'] ?? 0))->lockForUpdate()->first();

                if ($saleItem === null || $saleItem->sale_id !== $sale->getKey()) {
                    throw ValidationException::withMessages(['items' => 'Barang retur tidak berasal dari penjualan ini.']);
                }

                $quantity = bcadd((string) ($row['quantity'] ?? '0'), '0', 3);

                if (bccomp($quantity, '0', 3) <= 0) {
                    throw ValidationException::withMessages(['items' => 'Jumlah retur harus lebih dari nol.']);
                }

                $remaining = bcsub((string) $saleItem->quantity, (string) $saleItem->returned_quantity, 3);

                if (bccomp($quantity, $remaining, 3) > 0) {
                    throw ValidationException::withMessages(['items' => 'Jumlah retur melebihi jumlah yang dibeli.']);
                }

                $subtotalCents = Money::multiplyCents(Money::toCents($saleItem->unit_price), $quantity);
                $totalCents += $subtotalCents;

                SalesReturnItem::create([
                    'sales_return_id' => $return->getKey(),
                    'sale_item_id' => $saleItem->getKey(),
                    'product_id' => $saleItem->product_id,
                    'quantity' => $quantity,
                    'unit_price' => $saleItem->unit_price,
                    'subtotal' => Money::fromCents($subtotalCents),
                ]);

                $saleItem->forceFill([
                    'returned_quantity' => bcadd((string) $saleItem->returned_quantity, $quantity, 3),
                ])->save();

                $balance = StockBalance::query()
                    ->where('warehouse_id', $sale->warehouse_id)
                    ->where('product_id', $saleItem->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($balance === null) {
                    $balance = StockBalance::create([
                        'warehouse_id' => $sale->warehouse_id,
                        'product_id' => $saleItem->product_id,
                        'quantity' => 0,
                        'average_cost' => $saleItem->cost_price,
                    ]);
                }

                $newQuantity = bcadd((string) $balance->quantity, $quantity, 3);
                $balance->forceFill(['quantity' => $newQuantity])->save();

                StockMovement::create([
                    'warehouse_id' => $sale->warehouse_id,
                    'product_id' => $saleItem->product_id,
                    'type' => 'masuk',
                    'quantity' => $quantity,
                    'balance_after' => $newQuantity,
                    'reference_type' => 'sales_return',
                    'reference_id' => $return->getKey(),
                    'created_by' => $user->getKey(),
                ]);
            }

            $return->forceFill(['total' => Money::fromCents($totalCents)])->save();

            $allReturned = $sale->items()->whereRaw('returned_quantity < quantity')->doesntExist();
            $sale->forceFill(['status' => $allReturned ? 'retur' : 'retur_sebagian'])->save();

            $this->audit->log('sale.returned', $sale, [], [
                'return_number' => $return->number,
                'total' => $return->total,
                'reason' => $reason,
            ], 'Retur penjualan', $user->getKey());

            return $return->fresh(['items']);
        });
    }
}
