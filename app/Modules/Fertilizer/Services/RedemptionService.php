<?php

namespace App\Modules\Fertilizer\Services;

use App\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Fertilizer\Events\FertilizerRedeemed;
use App\Modules\Fertilizer\Events\FertilizerRedemptionCancelled;
use App\Modules\Fertilizer\Models\Farmer;
use App\Modules\Fertilizer\Models\FarmerAllocation;
use App\Modules\Fertilizer\Models\Fertilizer;
use App\Modules\Fertilizer\Models\FertilizerDistribution;
use App\Modules\Fertilizer\Models\FertilizerDistributionItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penebusan pupuk bersubsidi.
 * - Petani wajib terverifikasi dan alokasi wajib terverifikasi.
 * - Tidak boleh melebihi sisa alokasi atau stok.
 * - Lock baris alokasi + idempotency key mencegah penebusan ganda.
 * - Pembatalan mengembalikan alokasi & stok serta tercatat di audit.
 */
class RedemptionService
{
    public function __construct(
        private readonly FertilizerStockService $stock,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  list<array{allocation_id:int, quantity:mixed}>  $items
     */
    public function redeem(
        Farmer $farmer,
        array $items,
        string $idempotencyKey,
        User $user,
        ?string $notes = null,
    ): FertilizerDistribution {
        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Tidak ada pupuk yang ditebus.']);
        }

        $existing = FertilizerDistribution::query()->where('idempotency_key', $idempotencyKey)->first();

        if ($existing !== null) {
            return $existing;
        }

        $distribution = DB::transaction(function () use ($farmer, $items, $idempotencyKey, $user, $notes): FertilizerDistribution {
            $farmer = Farmer::query()->whereKey($farmer->getKey())->lockForUpdate()->firstOrFail();

            if (! $farmer->isVerified()) {
                throw ValidationException::withMessages(['farmer' => 'Petani belum terverifikasi.']);
            }

            $allocationIds = array_map(fn (array $item): int => (int) ($item['allocation_id'] ?? 0), $items);
            sort($allocationIds);

            $allocations = FarmerAllocation::query()
                ->whereIn('id', $allocationIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $distribution = FertilizerDistribution::create([
                'number' => 'TMP-'.uniqid(),
                'farmer_id' => $farmer->getKey(),
                'idempotency_key' => $idempotencyKey,
                'total' => 0,
                'status' => 'selesai',
                'distributed_by' => $user->getKey(),
                'distributed_at' => now(),
                'notes' => $notes,
            ]);

            $distribution->forceFill([
                'number' => 'PUPUK-'.now()->format('Ymd').'-'.str_pad((string) $distribution->getKey(), 5, '0', STR_PAD_LEFT),
            ])->save();

            $totalCents = 0;

            foreach ($items as $row) {
                $allocation = $allocations->get((int) ($row['allocation_id'] ?? 0));

                if ($allocation === null || $allocation->farmer_id !== $farmer->getKey()) {
                    throw ValidationException::withMessages(['items' => 'Alokasi tidak berasal dari petani ini.']);
                }

                if ($allocation->verification_status !== 'terverifikasi') {
                    throw ValidationException::withMessages(['items' => 'Alokasi belum diverifikasi petugas.']);
                }

                $quantity = bcadd((string) ($row['quantity'] ?? '0'), '0', 3);

                if (bccomp($quantity, '0', 3) <= 0) {
                    throw ValidationException::withMessages(['items' => 'Jumlah tebus harus lebih dari nol.']);
                }

                $remaining = $allocation->remaining();

                if (bccomp($quantity, $remaining, 3) > 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Jumlah melebihi sisa alokasi (sisa '.$remaining.').',
                    ]);
                }

                $fertilizer = Fertilizer::query()->findOrFail($allocation->fertilizer_id);
                $subtotalCents = (int) round((float) bcmul(bcmul((string) $fertilizer->price, $quantity, 4), '100', 0));
                $totalCents += $subtotalCents;

                $this->stock->issue($fertilizer, $quantity, 'fertilizer_distribution', $distribution->getKey(), $user);

                FertilizerDistributionItem::create([
                    'fertilizer_distribution_id' => $distribution->getKey(),
                    'farmer_allocation_id' => $allocation->getKey(),
                    'fertilizer_id' => $fertilizer->getKey(),
                    'quantity' => $quantity,
                    'unit_price' => (string) $fertilizer->price,
                    'subtotal' => bcdiv((string) $subtotalCents, '100', 2),
                ]);

                $allocation->forceFill([
                    'redeemed_quantity' => bcadd((string) $allocation->redeemed_quantity, $quantity, 3),
                ])->save();
            }

            $distribution->forceFill(['total' => bcdiv((string) $totalCents, '100', 2)])->save();

            $this->audit->log('fertilizer.redemption.created', $distribution, [], [
                'number' => $distribution->number,
                'total' => $distribution->total,
            ], 'Penebusan pupuk', $user->getKey());

            return $distribution->fresh(['farmer.person', 'items.fertilizer']);
        });

        FertilizerRedeemed::dispatch($distribution);

        return $distribution;
    }

    public function cancel(FertilizerDistribution $distribution, User $user, string $reason): FertilizerDistribution
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }

        $cancelled = DB::transaction(function () use ($distribution, $user, $reason): FertilizerDistribution {
            $distribution = FertilizerDistribution::query()->whereKey($distribution->getKey())->lockForUpdate()->firstOrFail();

            if ($distribution->status === 'dibatalkan') {
                throw ValidationException::withMessages(['distribution' => 'Penebusan ini sudah dibatalkan.']);
            }

            foreach ($distribution->items as $item) {
                $allocation = FarmerAllocation::query()->whereKey($item->farmer_allocation_id)->lockForUpdate()->firstOrFail();
                $allocation->forceFill([
                    'redeemed_quantity' => bcsub((string) $allocation->redeemed_quantity, (string) $item->quantity, 3),
                ])->save();

                $this->stock->receive(
                    Fertilizer::query()->findOrFail($item->fertilizer_id),
                    (string) $item->quantity,
                    $user,
                    'Pembatalan '.$distribution->number,
                );
            }

            $distribution->forceFill([
                'status' => 'dibatalkan',
                'cancelled_at' => now(),
                'cancelled_by' => $user->getKey(),
                'cancellation_reason' => $reason,
            ])->save();

            $this->audit->log('fertilizer.redemption.cancelled', $distribution, [], ['reason' => $reason], 'Penebusan pupuk dibatalkan', $user->getKey());

            return $distribution->fresh();
        });

        FertilizerRedemptionCancelled::dispatch($cancelled, $reason);

        return $cancelled;
    }
}
