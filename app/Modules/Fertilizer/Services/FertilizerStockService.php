<?php

namespace App\Modules\Fertilizer\Services;

use App\Models\User;
use App\Modules\Fertilizer\Models\Fertilizer;
use App\Modules\Fertilizer\Models\FertilizerStockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FertilizerStockService
{
    public function receive(Fertilizer $fertilizer, string $quantity, ?User $user = null, ?string $notes = null): string
    {
        if (bccomp($quantity, '0', 3) <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah harus lebih dari nol.']);
        }

        return DB::transaction(function () use ($fertilizer, $quantity, $user, $notes): string {
            $fertilizer = Fertilizer::query()->whereKey($fertilizer->getKey())->lockForUpdate()->firstOrFail();
            $balance = bcadd($fertilizer->stock(), $quantity, 3);

            FertilizerStockMovement::create([
                'fertilizer_id' => $fertilizer->getKey(),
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

    public function issue(Fertilizer $fertilizer, string $quantity, string $referenceType, ?int $referenceId, ?User $user = null): string
    {
        if (bccomp($quantity, '0', 3) <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah harus lebih dari nol.']);
        }

        return DB::transaction(function () use ($fertilizer, $quantity, $referenceType, $referenceId, $user): string {
            $fertilizer = Fertilizer::query()->whereKey($fertilizer->getKey())->lockForUpdate()->firstOrFail();
            $stock = $fertilizer->stock();

            if (bccomp($stock, $quantity, 3) < 0) {
                throw ValidationException::withMessages(['quantity' => 'Stok pupuk tidak mencukupi.']);
            }

            $balance = bcsub($stock, $quantity, 3);

            FertilizerStockMovement::create([
                'fertilizer_id' => $fertilizer->getKey(),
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
}
