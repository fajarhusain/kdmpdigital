<?php

namespace App\Modules\LPG\Services;

use App\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\LPG\Models\LpgQuotaPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kebijakan kuota LPG adalah kebijakan operasional koperasi (bukan ketentuan
 * pemerintah). Hanya boleh ada satu kebijakan aktif pada satu waktu.
 */
class QuotaPolicyService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function activate(array $data, User $user): LpgQuotaPolicy
    {
        $max = (int) ($data['max_cylinders'] ?? 0);
        $period = (int) ($data['period_days'] ?? 0);

        if ($max < 1) {
            throw ValidationException::withMessages(['max_cylinders' => 'Maksimal tabung minimal 1.']);
        }

        if ($period < 1) {
            throw ValidationException::withMessages(['period_days' => 'Periode minimal 1 hari.']);
        }

        return DB::transaction(function () use ($data, $max, $period, $user): LpgQuotaPolicy {
            LpgQuotaPolicy::query()->where('is_active', true)->lockForUpdate()->get()
                ->each(fn (LpgQuotaPolicy $policy) => $policy->forceFill(['is_active' => false])->save());

            $policy = LpgQuotaPolicy::create([
                'name' => (string) ($data['name'] ?? 'Kebijakan kuota LPG'),
                'max_cylinders' => $max,
                'period_days' => $period,
                'starts_at' => $data['starts_at'] ?? now()->toDateString(),
                'ends_at' => $data['ends_at'] ?? null,
                'is_active' => true,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->getKey(),
            ]);

            $this->audit->log('lpg.quota_policy.activated', $policy, [], [
                'max_cylinders' => $policy->max_cylinders,
                'period_days' => $policy->period_days,
                'starts_at' => (string) $policy->starts_at,
                'ends_at' => $policy->ends_at ? (string) $policy->ends_at : null,
            ], 'Kebijakan kuota LPG diaktifkan', $user->getKey());

            return $policy;
        });
    }

    public function activeOn(\DateTimeInterface|string|null $date = null): ?LpgQuotaPolicy
    {
        $date = $date ?? now();
        $day = $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : $date;

        return LpgQuotaPolicy::query()
            ->where('is_active', true)
            ->whereDate('starts_at', '<=', $day)
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhereDate('ends_at', '>=', $day))
            ->orderByDesc('starts_at')
            ->first();
    }
}
