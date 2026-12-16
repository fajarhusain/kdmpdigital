<?php

namespace App\Modules\Retail\Services;

use App\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Retail\Models\StockBalance;
use App\Modules\Retail\Models\StockOpname;
use App\Modules\Retail\Models\StockOpnameItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockOpnameService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  list<array{product_id:int, counted_quantity:mixed}>  $items
     */
    public function create(int $warehouseId, array $items, User $user, ?string $notes = null): StockOpname
    {
        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Opname tanpa barang.']);
        }

        return DB::transaction(function () use ($warehouseId, $items, $user, $notes): StockOpname {
            $opname = StockOpname::create([
                'number' => 'TMP-'.uniqid(),
                'warehouse_id' => $warehouseId,
                'counted_at' => now()->toDateString(),
                'status' => 'draft',
                'notes' => $notes,
                'created_by' => $user->getKey(),
            ]);

            $opname->forceFill([
                'number' => 'SO-'.now()->format('Ymd').'-'.str_pad((string) $opname->getKey(), 5, '0', STR_PAD_LEFT),
            ])->save();

            foreach ($items as $row) {
                $productId = (int) ($row['product_id'] ?? 0);
                $counted = bcadd((string) ($row['counted_quantity'] ?? '0'), '0', 3);

                if ($productId <= 0 || bccomp($counted, '0', 3) < 0) {
                    throw ValidationException::withMessages(['items' => 'Baris opname tidak valid.']);
                }

                $balance = StockBalance::query()
                    ->where('warehouse_id', $warehouseId)
                    ->where('product_id', $productId)
                    ->lockForUpdate()
                    ->first();

                $system = (string) ($balance?->quantity ?? '0');

                StockOpnameItem::create([
                    'stock_opname_id' => $opname->getKey(),
                    'product_id' => $productId,
                    'system_quantity' => $system,
                    'counted_quantity' => $counted,
                    'difference' => bcsub($counted, $system, 3),
                ]);
            }

            return $opname->fresh(['items']);
        });
    }

    public function finalize(StockOpname $opname, User $user): StockOpname
    {
        return DB::transaction(function () use ($opname, $user): StockOpname {
            $opname = StockOpname::query()->whereKey($opname->getKey())->lockForUpdate()->firstOrFail();

            if ($opname->status === 'selesai') {
                throw ValidationException::withMessages(['opname' => 'Opname ini sudah diselesaikan.']);
            }

            foreach ($opname->items as $item) {
                $this->inventory->adjust(
                    $opname->warehouse_id,
                    $item->product_id,
                    (string) $item->counted_quantity,
                    $user->getKey(),
                    'Stock opname '.$opname->number,
                );
            }

            $opname->forceFill(['status' => 'selesai'])->save();

            $this->audit->log('stock_opname.finalized', $opname, [], ['number' => $opname->number], 'Stock opname diselesaikan', $user->getKey());

            return $opname->fresh();
        });
    }
}
