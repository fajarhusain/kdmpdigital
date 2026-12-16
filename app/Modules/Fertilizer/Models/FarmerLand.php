<?php

namespace App\Modules\Fertilizer\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FarmerLand extends Model
{
    protected $fillable = ['farmer_id', 'area_ha', 'location', 'commodity_id', 'planting_period', 'notes'];

    protected function casts(): array
    {
        return ['area_ha' => 'decimal:2'];
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Farmer::class);
    }

    public function commodity(): BelongsTo
    {
        return $this->belongsTo(Commodity::class);
    }
}
