<?php

namespace App\Modules\Retail\Services;

use App\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Retail\Events\PurchaseReceived;
use App\Modules\Retail\Models\GoodsReceipt;
use App\Modules\Retail\Models\GoodsReceiptItem;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\PurchaseOrder;
use App\Modules\Retail\Models\PurchaseOrderItem;
use App\Modules\Retail\Models\PurchaseReturn;
use App\Modules\Retail\Models\PurchaseReturnItem;
use App\Modules\Retail\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  list<array{product_id:int, quantity:mixed, unit_cost:mixed}>  $items
     */
    public function createOrder(
        int $supplierId,
        int $warehouseId,
        array $items,
        User $user,
        ?string $expectedAt = null,
        ?string $notes = null,
    ): PurchaseOrder {
        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Purchase order tanpa barang.']);
        }

        return DB::transaction(function () use ($supplierId, $warehouseId, $items, $user, $expectedAt, $notes): PurchaseOrder {
            $order = PurchaseOrder::create([
                'number' => 'TMP-'.uniqid(),
                'supplier_id' => $supplierId,
                'warehouse_id' => $warehouseId,
                'status' => 'dipesan',
                'ordered_at' => now()->toDateString(),
                'expected_at' => $expectedAt,
                'total' => 0,
                'notes' => $notes,
                'created_by' => $user->getKey(),
            ]);

            $order->forceFill([
                'number' => 'PO-'.now()->format('Ymd').'-'.str_pad((string) $order->getKey(), 5, '0', STR_PAD_LEFT),
            ])->save();

            $totalCents = 0;

            foreach ($items as $row) {
                $productId = (int) ($row['product_id'] ?? 0);
                $quantity = bcadd((string) ($row['quantity'] ?? '0'), '0', 3);
                $unitCost = bcadd((string) ($row['unit_cost'] ?? '0'), '0', 2);

                if ($productId <= 0 || bccomp($quantity, '0', 3) <= 0 || bccomp($unitCost, '0', 2) < 0) {
                    throw ValidationException::withMessages(['items' => 'Baris pembelian tidak valid.']);
                }

                if (! Product::query()->whereKey($productId)->exists()) {
                    throw ValidationException::withMessages(['items' => 'Produk tidak ditemukan.']);
                }

                $subtotalCents = Money::multiplyCents(Money::toCents($unitCost), $quantity);
                $totalCents += $subtotalCents;

                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->getKey(),
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'received_quantity' => 0,
                    'unit_cost' => $unitCost,
                    'subtotal' => Money::fromCents($subtotalCents),
                ]);
            }

            $order->forceFill(['total' => Money::fromCents($totalCents)])->save();

            $this->audit->log('purchase_order.created', $order, [], ['number' => $order->number, 'total' => $order->total], 'Purchase order dibuat', $user->getKey());

            return $order->fresh(['items']);
        });
    }

    /**
     * @param  list<array{purchase_order_item_id:int, quantity:mixed}>  $items
     */
    public function receive(PurchaseOrder $order, array $items, User $user, ?string $notes = null): GoodsReceipt
    {
        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Tidak ada barang yang diterima.']);
        }

        $receipt = DB::transaction(function () use ($order, $items, $user, $notes): GoodsReceipt {
            $order = PurchaseOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (in_array($order->status, ['dibatalkan', 'diterima'], true)) {
                throw ValidationException::withMessages(['purchase_order' => 'Purchase order ini tidak dapat menerima barang.']);
            }

            $receipt = GoodsReceipt::create([
                'number' => 'TMP-'.uniqid(),
                'purchase_order_id' => $order->getKey(),
                'received_at' => now()->toDateString(),
                'total' => 0,
                'notes' => $notes,
                'received_by' => $user->getKey(),
            ]);

            $receipt->forceFill([
                'number' => 'GR-'.now()->format('Ymd').'-'.str_pad((string) $receipt->getKey(), 5, '0', STR_PAD_LEFT),
            ])->save();

            $totalCents = 0;

            foreach ($items as $row) {
                $item = PurchaseOrderItem::query()->whereKey((int) ($row['purchase_order_item_id'] ?? 0))->lockForUpdate()->first();

                if ($item === null || $item->purchase_order_id !== $order->getKey()) {
                    throw ValidationException::withMessages(['items' => 'Baris penerimaan tidak valid.']);
                }

                $quantity = bcadd((string) ($row['quantity'] ?? '0'), '0', 3);

                if (bccomp($quantity, '0', 3) <= 0) {
                    throw ValidationException::withMessages(['items' => 'Jumlah terima harus lebih dari nol.']);
                }

                $remaining = bcsub((string) $item->quantity, (string) $item->received_quantity, 3);

                if (bccomp($quantity, $remaining, 3) > 0) {
                    throw ValidationException::withMessages(['items' => 'Jumlah terima melebihi sisa pesanan.']);
                }

                $subtotalCents = Money::multiplyCents(Money::toCents($item->unit_cost), $quantity);
                $totalCents += $subtotalCents;

                GoodsReceiptItem::create([
                    'goods_receipt_id' => $receipt->getKey(),
                    'purchase_order_item_id' => $item->getKey(),
                    'product_id' => $item->product_id,
                    'quantity' => $quantity,
                    'unit_cost' => $item->unit_cost,
                    'subtotal' => Money::fromCents($subtotalCents),
                ]);

                $item->forceFill([
                    'received_quantity' => bcadd((string) $item->received_quantity, $quantity, 3),
                ])->save();

                $this->inventory->receive(
                    $order->warehouse_id,
                    $item->product_id,
                    $quantity,
                    (string) $item->unit_cost,
                    'goods_receipt',
                    $receipt->getKey(),
                    $user->getKey(),
                    'Penerimaan barang '.$receipt->number,
                );
            }

            $receipt->forceFill(['total' => Money::fromCents($totalCents)])->save();

            $allReceived = $order->items()->whereRaw('received_quantity < quantity')->doesntExist();
            $anyReceived = $order->items()->where('received_quantity', '>', 0)->exists();
            $order->forceFill([
                'status' => $allReceived ? 'diterima' : ($anyReceived ? 'diterima_sebagian' : 'dipesan'),
            ])->save();

            $this->audit->log('purchase_order.received', $order, [], [
                'receipt' => $receipt->number,
                'total' => $receipt->total,
            ], 'Barang diterima', $user->getKey());

            return $receipt->fresh(['items']);
        });

        PurchaseReceived::dispatch($receipt);

        return $receipt;
    }

    /**
     * Retur pembelian: barang dikembalikan ke pemasok, stok berkurang.
     *
     * @param  list<array{product_id:int, quantity:mixed, unit_cost:mixed}>  $items
     */
    public function returnToSupplier(PurchaseOrder $order, array $items, string $reason, User $user): PurchaseReturn
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan retur pembelian wajib diisi.']);
        }

        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Tidak ada barang yang diretur.']);
        }

        if (! in_array($order->status, ['diterima', 'diterima_sebagian'], true)) {
            throw ValidationException::withMessages(['purchase_order' => 'Retur hanya untuk pembelian yang sudah diterima.']);
        }

        return DB::transaction(function () use ($order, $items, $reason, $user): PurchaseReturn {
            $order = PurchaseOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            $return = PurchaseReturn::create([
                'number' => 'TMP-'.uniqid(),
                'purchase_order_id' => $order->getKey(),
                'total' => 0,
                'reason' => $reason,
                'created_by' => $user->getKey(),
            ]);

            $return->forceFill([
                'number' => 'PRET-'.now()->format('Ymd').'-'.str_pad((string) $return->getKey(), 5, '0', STR_PAD_LEFT),
            ])->save();

            $totalCents = 0;

            foreach ($items as $row) {
                $productId = (int) ($row['product_id'] ?? 0);
                $quantity = bcadd((string) ($row['quantity'] ?? '0'), '0', 3);
                $unitCost = bcadd((string) ($row['unit_cost'] ?? '0'), '0', 2);

                if ($productId <= 0 || bccomp($quantity, '0', 3) <= 0) {
                    throw ValidationException::withMessages(['items' => 'Baris retur pembelian tidak valid.']);
                }

                $subtotalCents = Money::multiplyCents(Money::toCents($unitCost), $quantity);
                $totalCents += $subtotalCents;

                PurchaseReturnItem::create([
                    'purchase_return_id' => $return->getKey(),
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'subtotal' => Money::fromCents($subtotalCents),
                ]);

                $this->inventory->issue(
                    $order->warehouse_id,
                    $productId,
                    $quantity,
                    'purchase_return',
                    $return->getKey(),
                    $user->getKey(),
                    'Retur pembelian '.$return->number,
                );
            }

            $return->forceFill(['total' => Money::fromCents($totalCents)])->save();

            $this->audit->log('purchase_order.returned', $order, [], [
                'return_number' => $return->number,
                'total' => $return->total,
                'reason' => $reason,
            ], 'Retur pembelian', $user->getKey());

            return $return->fresh(['items']);
        });
    }
}
