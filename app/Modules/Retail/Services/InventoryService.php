<?php

namespace App\Modules\Retail\Services;

use App\Modules\Core\Services\AuditLogger;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\StockBalance;
use App\Modules\Retail\Models\StockMovement;
use App\Modules\Retail\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya pintu perubahan stok. Semua mutasi memakai transaksi database
 * dan row lock, sehingga stok tidak pernah negatif walau ada permintaan paralel.
 */
class InventoryService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function balance(Warehouse $warehouse, Product $product, bool $lock = false): ?StockBalance
    {
        $query = StockBalance::query()
            ->where('warehouse_id', $warehouse->getKey())
            ->where('product_id', $product->getKey());

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    private function lockBalance(int $warehouseId, int $productId): StockBalance
    {
        $balance = StockBalance::query()
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        if ($balance === null) {
            $balance = StockBalance::create([
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'quantity' => 0,
                'average_cost' => 0,
            ]);

            $balance = StockBalance::query()->whereKey($balance->getKey())->lockForUpdate()->firstOrFail();
        }

        return $balance;
    }

    public function receive(
        int $warehouseId,
        int $productId,
        string $quantity,
        string $unitCost,
        string $referenceType,
        ?int $referenceId = null,
        ?int $userId = null,
        ?string $notes = null,
    ): StockBalance {
        if (bccomp($quantity, '0', 3) <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah harus lebih besar dari nol.']);
        }

        return DB::transaction(function () use ($warehouseId, $productId, $quantity, $unitCost, $referenceType, $referenceId, $userId, $notes): StockBalance {
            $balance = $this->lockBalance($warehouseId, $productId);

            $oldQty = (string) $balance->quantity;
            $oldCost = (string) $balance->average_cost;
            $newQty = bcadd($oldQty, $quantity, 3);

            $oldValue = bcmul($oldQty, $oldCost, 4);
            $incomingValue = bcmul($quantity, $unitCost, 4);
            $newAverage = bccomp($newQty, '0', 3) === 0
                ? '0'
                : bcdiv(bcadd($oldValue, $incomingValue, 4), $newQty, 2);

            $balance->forceFill([
                'quantity' => $newQty,
                'average_cost' => $newAverage,
            ])->save();

            StockMovement::create([
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'type' => 'masuk',
                'quantity' => $quantity,
                'balance_after' => $newQty,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
                'created_by' => $userId,
            ]);

            return $balance;
        });
    }

    public function issue(
        int $warehouseId,
        int $productId,
        string $quantity,
        string $referenceType,
        ?int $referenceId = null,
        ?int $userId = null,
        ?string $notes = null,
    ): StockBalance {
        if (bccomp($quantity, '0', 3) <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah harus lebih besar dari nol.']);
        }

        return DB::transaction(function () use ($warehouseId, $productId, $quantity, $referenceType, $referenceId, $userId, $notes): StockBalance {
            $balance = $this->lockBalance($warehouseId, $productId);

            if (bccomp((string) $balance->quantity, $quantity, 3) < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stok tidak mencukupi untuk produk ini.',
                ]);
            }

            $newQty = bcsub((string) $balance->quantity, $quantity, 3);
            $balance->forceFill(['quantity' => $newQty])->save();

            StockMovement::create([
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'type' => 'keluar',
                'quantity' => $quantity,
                'balance_after' => $newQty,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
                'created_by' => $userId,
            ]);

            return $balance;
        });
    }

    public function adjust(
        int $warehouseId,
        int $productId,
        string $countedQuantity,
        ?int $userId = null,
        ?string $notes = null,
    ): StockBalance {
        if (bccomp($countedQuantity, '0', 3) < 0) {
            throw ValidationException::withMessages(['counted_quantity' => 'Jumlah fisik tidak boleh negatif.']);
        }

        return DB::transaction(function () use ($warehouseId, $productId, $countedQuantity, $userId, $notes): StockBalance {
            $balance = $this->lockBalance($warehouseId, $productId);
            $difference = bcsub($countedQuantity, (string) $balance->quantity, 3);

            $balance->forceFill(['quantity' => $countedQuantity])->save();

            if (bccomp($difference, '0', 3) !== 0) {
                StockMovement::create([
                    'warehouse_id' => $warehouseId,
                    'product_id' => $productId,
                    'type' => 'opname',
                    'quantity' => $difference,
                    'balance_after' => $countedQuantity,
                    'reference_type' => 'stock_opname',
                    'notes' => $notes,
                    'created_by' => $userId,
                ]);
            }

            return $balance;
        });
    }

    /**
     * Transfer stok antar gudang. Baris dikunci berurutan untuk mencegah deadlock.
     */
    public function transfer(
        int $fromWarehouseId,
        int $toWarehouseId,
        int $productId,
        string $quantity,
        ?int $userId = null,
    ): void {
        if ($fromWarehouseId === $toWarehouseId) {
            throw ValidationException::withMessages(['warehouse' => 'Gudang asal dan tujuan harus berbeda.']);
        }

        if (bccomp($quantity, '0', 3) <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah transfer harus lebih besar dari nol.']);
        }

        DB::transaction(function () use ($fromWarehouseId, $toWarehouseId, $productId, $quantity, $userId): void {
            $ids = [$fromWarehouseId, $toWarehouseId];
            sort($ids);

            $balances = [];
            foreach ($ids as $id) {
                $balances[$id] = $this->lockBalance($id, $productId);
            }

            $from = $balances[$fromWarehouseId];

            if (bccomp((string) $from->quantity, $quantity, 3) < 0) {
                throw ValidationException::withMessages(['quantity' => 'Stok asal tidak mencukupi.']);
            }

            $newFrom = bcsub((string) $from->quantity, $quantity, 3);
            $from->forceFill(['quantity' => $newFrom])->save();

            $to = $balances[$toWarehouseId];
            $newTo = bcadd((string) $to->quantity, $quantity, 3);
            $to->forceFill(['quantity' => $newTo, 'average_cost' => $from->average_cost])->save();

            StockMovement::create([
                'warehouse_id' => $fromWarehouseId,
                'product_id' => $productId,
                'type' => 'transfer_keluar',
                'quantity' => $quantity,
                'balance_after' => $newFrom,
                'reference_type' => 'transfer',
                'created_by' => $userId,
            ]);

            StockMovement::create([
                'warehouse_id' => $toWarehouseId,
                'product_id' => $productId,
                'type' => 'transfer_masuk',
                'quantity' => $quantity,
                'balance_after' => $newTo,
                'reference_type' => 'transfer',
                'created_by' => $userId,
            ]);

            $this->audit->log('stock.transferred', null, [], [
                'from' => $fromWarehouseId,
                'to' => $toWarehouseId,
                'product_id' => $productId,
                'quantity' => $quantity,
            ], 'Transfer stok', $userId);
        });
    }
}
