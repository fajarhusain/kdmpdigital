<?php

namespace App\Modules\LPG\Models;

use App\Modules\Core\Models\Family;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LpgQuotaUsage extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'lpg_quota_usage';

    protected $fillable = ['family_id', 'lpg_distribution_id', 'quantity', 'window_start', 'window_end', 'cancelled_at', 'created_at'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'window_start' => 'date', 'window_end' => 'date', 'cancelled_at' => 'datetime', 'created_at' => 'datetime'];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(LpgDistribution::class, 'lpg_distribution_id');
    }
}
