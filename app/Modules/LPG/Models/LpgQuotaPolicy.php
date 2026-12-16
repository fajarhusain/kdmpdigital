<?php

namespace App\Modules\LPG\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LpgQuotaPolicy extends Model
{
    protected $fillable = ['name', 'max_cylinders', 'period_days', 'starts_at', 'ends_at', 'is_active', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['max_cylinders' => 'integer', 'period_days' => 'integer', 'starts_at' => 'date', 'ends_at' => 'date', 'is_active' => 'boolean'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isEffectiveOn(\DateTimeInterface|string $date): bool
    {
        $date = (string) (is_string($date) ? $date : $date->format('Y-m-d'));

        if (! $this->is_active || $this->starts_at->format('Y-m-d') > $date) {
            return false;
        }

        return $this->ends_at === null || $this->ends_at->format('Y-m-d') >= $date;
    }
}
