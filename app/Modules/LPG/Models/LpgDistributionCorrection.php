<?php

namespace App\Modules\LPG\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class LpgDistributionCorrection extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['lpg_distribution_id', 'action', 'reason', 'data', 'created_by'];

    protected function casts(): array
    {
        return ['data' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Koreksi distribusi tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Koreksi distribusi tidak dapat dihapus.'));
    }

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(LpgDistribution::class, 'lpg_distribution_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
