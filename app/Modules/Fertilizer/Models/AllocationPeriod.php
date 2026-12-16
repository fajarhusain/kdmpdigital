<?php

namespace App\Modules\Fertilizer\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AllocationPeriod extends Model
{
    protected $fillable = ['name', 'starts_at', 'ends_at', 'is_active', 'notes'];

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date', 'is_active' => 'boolean'];
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(FarmerAllocation::class);
    }
}
