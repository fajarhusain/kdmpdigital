<?php

namespace App\Modules\LPG\Services;

use App\Models\User;
use App\Modules\LPG\Models\LpgProduct;
use App\Modules\LPG\Models\LpgStockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Stok tabung LPG. Baris produk dikunci saat mutasi agar saldo konsisten
 * walau ada penerimaan/distribusi paralel.
 */
class LpgStockService
{
    public function stock(LpgProduct $product): int
    {
        return $product->stock();
    }

    public function receive(LpgProduct $product, int $quantity, ?User $user = null, ?string $notes = null): int
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah tabung minimal 1.']);
        }

        return DB::transaction(function () use ($product, $quantity, $user, $notes): int {
            $product = LpgProduct::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            $balance = $product->stock() + $quantity;

            LpgStockMovement::create([
                'lpg_product_id' => $product->getKey(),
                'type' => 'masuk',
                'quantity' => $quantity,
                'balance_after' => $balance,
                'reference_type' => 'penerimaan',
                'notes' => $notes,
                'created_by' => $user?->getKey(),
            ]);

            return $balance;
        });
    }

    public function issue(LpgProduct $product, int $quantity, string $referenceType, ?int $referenceId, ?User $user = null): int
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah tabung minimal 1.']);
        }

        return DB::transaction(function () use ($product, $quantity, $referenceType, $referenceId, $user): int {
            $product = LpgProduct::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            $stock = $product->stock();

            if ($stock < $quantity) {
                throw ValidationException::withMessages(['quantity' => 'Stok LPG tidak mencukupi.']);
            }

            $balance = $stock - $quantity;

            LpgStockMovement::create([
                'lpg_product_id' => $product->getKey(),
                'type' => 'keluar',
                'quantity' => $quantity,
                'balance_after' => $balance,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'created_by' => $user?->getKey(),
            ]);

            return $balance;
        });
    }

    public function restore(LpgProduct $product, int $quantity, string $referenceType, ?int $referenceId, ?User $user = null, ?string $notes = null): int
    {
        return DB::transaction(function () use ($product, $quantity, $referenceType, $referenceId, $user, $notes): int {
            $product = LpgProduct::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            $balance = $product->stock() + $quantity;

            LpgStockMovement::create([
                'lpg_product_id' => $product->getKey(),
                'type' => 'masuk',
                'quantity' => $quantity,
                'balance_after' => $balance,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
                'created_by' => $user?->getKey(),
            ]);

            return $balance;
        });
    }
}
