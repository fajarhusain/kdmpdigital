<?php

namespace App\Modules\LPG\Services;

use App\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\LPG\Events\LpgDistributed;
use App\Modules\LPG\Events\LpgDistributionCancelled;
use App\Modules\LPG\Models\LpgDistribution;
use App\Modules\LPG\Models\LpgDistributionCorrection;
use App\Modules\LPG\Models\LpgProduct;
use App\Modules\LPG\Models\LpgQuotaUsage;
use App\Modules\LPG\Models\LpgRegistration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Distribusi LPG 3 kg.
 * - Registrasi wajib terverifikasi.
 * - Kuota & stok divalidasi di server dengan row lock.
 * - idempotency_key unik mencegah distribusi ganda.
 * - Pembatalan mengembalikan stok & kuota, tercatat di tabel koreksi dan audit.
 */
class DistributionService
{
    public function __construct(
        private readonly QuotaPolicyService $policies,
        private readonly LpgStockService $stock,
        private readonly AuditLogger $audit,
    ) {}

    public function distribute(
        LpgRegistration $registration,
        LpgProduct $product,
        int $quantity,
        string $idempotencyKey,
        User $user,
        ?string $notes = null,
        ?string $proofPath = null,
    ): LpgDistribution {
        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah tabung minimal 1.']);
        }

        $existing = LpgDistribution::query()->where('idempotency_key', $idempotencyKey)->first();

        if ($existing !== null) {
            return $existing;
        }

        $distribution = DB::transaction(function () use ($registration, $product, $quantity, $idempotencyKey, $user, $notes, $proofPath): LpgDistribution {
            $registration = LpgRegistration::query()->whereKey($registration->getKey())->lockForUpdate()->firstOrFail();

            if (! $registration->isVerified()) {
                throw ValidationException::withMessages([
                    'registration' => 'Registrasi belum terverifikasi; distribusi tidak dapat dilakukan.',
                ]);
            }

            $policy = $this->policies->activeOn();
            $max = $policy?->max_cylinders ?? (int) config('kdmp.lpg.default_max_cylinders', 1);
            $periodDays = $policy?->period_days ?? (int) config('kdmp.lpg.default_period_days', 7);

            $used = (int) LpgQuotaUsage::query()
                ->where('family_id', $registration->family_id)
                ->whereNull('cancelled_at')
                ->whereDate('window_end', '>=', now()->toDateString())
                ->sum('quantity');

            if ($used + $quantity > $max) {
                $next = $this->nextAllowedDate($registration);
                throw ValidationException::withMessages([
                    'quantity' => 'Kuota terlampaui. Maksimal '.$max.' tabung per '.$periodDays.' hari'
                        .($next ? '; dapat membeli lagi mulai '.$next->format('d/m/Y').'.' : '.'),
                ]);
            }

            $unitPrice = (string) $product->price;

            $distribution = LpgDistribution::create([
                'number' => 'TMP-'.uniqid(),
                'registration_id' => $registration->getKey(),
                'lpg_product_id' => $product->getKey(),
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total' => bcmul($unitPrice, (string) $quantity, 2),
                'idempotency_key' => $idempotencyKey,
                'status' => 'selesai',
                'distributed_by' => $user->getKey(),
                'distributed_at' => now(),
                'notes' => $notes,
                'proof_path' => $proofPath,
            ]);

            $distribution->forceFill([
                'number' => 'LPGD-'.now()->format('Ymd').'-'.str_pad((string) $distribution->getKey(), 5, '0', STR_PAD_LEFT),
            ])->save();

            LpgQuotaUsage::create([
                'family_id' => $registration->family_id,
                'lpg_distribution_id' => $distribution->getKey(),
                'quantity' => $quantity,
                'window_start' => now()->toDateString(),
                'window_end' => now()->addDays(max(0, $periodDays - 1))->toDateString(),
            ]);

            $this->stock->issue($product, $quantity, 'lpg_distribution', $distribution->getKey(), $user);

            $this->audit->log('lpg.distribution.created', $distribution, [], [
                'number' => $distribution->number,
                'quantity' => $quantity,
                'total' => $distribution->total,
            ], 'Distribusi LPG', $user->getKey());

            return $distribution->fresh(['registration.person', 'registration.family', 'product']);
        });

        LpgDistributed::dispatch($distribution);

        return $distribution;
    }

    public function cancel(LpgDistribution $distribution, User $user, string $reason): LpgDistribution
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }

        $cancelled = DB::transaction(function () use ($distribution, $user, $reason): LpgDistribution {
            $distribution = LpgDistribution::query()->whereKey($distribution->getKey())->lockForUpdate()->firstOrFail();

            if ($distribution->status === 'dibatalkan') {
                throw ValidationException::withMessages(['distribution' => 'Distribusi ini sudah dibatalkan.']);
            }

            LpgQuotaUsage::query()
                ->where('lpg_distribution_id', $distribution->getKey())
                ->update(['cancelled_at' => now()]);

            $this->stock->restore(
                LpgProduct::query()->findOrFail($distribution->lpg_product_id),
                (int) $distribution->quantity,
                'lpg_distribution_cancel',
                $distribution->getKey(),
                $user,
                'Pembatalan '.$distribution->number,
            );

            $distribution->forceFill([
                'status' => 'dibatalkan',
                'cancelled_at' => now(),
                'cancelled_by' => $user->getKey(),
                'cancellation_reason' => $reason,
            ])->save();

            LpgDistributionCorrection::create([
                'lpg_distribution_id' => $distribution->getKey(),
                'action' => 'pembatalan',
                'reason' => $reason,
                'data' => ['quantity' => $distribution->quantity, 'total' => $distribution->total],
                'created_by' => $user->getKey(),
            ]);

            $this->audit->log('lpg.distribution.cancelled', $distribution, [], ['reason' => $reason], 'Distribusi LPG dibatalkan', $user->getKey());

            return $distribution->fresh();
        });

        LpgDistributionCancelled::dispatch($cancelled, $reason);

        return $cancelled;
    }

    public function nextAllowedDate(LpgRegistration $registration): ?Carbon
    {
        $policy = $this->policies->activeOn();
        $periodDays = $policy?->period_days ?? (int) config('kdmp.lpg.default_period_days', 7);

        $latest = LpgQuotaUsage::query()
            ->where('family_id', $registration->family_id)
            ->whereNull('cancelled_at')
            ->orderByDesc('window_end')
            ->first();

        return $latest?->window_end?->copy()->addDay();
    }
}
