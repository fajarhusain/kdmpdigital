<?php

namespace App\Modules\Fertilizer\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FertilizerDistributionItem extends Model
{
    protected $fillable = ['fertilizer_distribution_id', 'farmer_allocation_id', 'fertilizer_id', 'quantity', 'unit_price', 'subtotal'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'unit_price' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(FertilizerDistribution::class, 'fertilizer_distribution_id');
    }

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(FarmerAllocation::class, 'farmer_allocation_id');
    }

    public function fertilizer(): BelongsTo
    {
        return $this->belongsTo(Fertilizer::class);
    }
}
