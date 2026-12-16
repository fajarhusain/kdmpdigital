<?php

namespace App\Modules\Fertilizer\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FarmerAllocation extends Model
{
    protected $fillable = ['allocation_period_id', 'farmer_id', 'fertilizer_id', 'allocated_quantity', 'redeemed_quantity', 'reference_number', 'source', 'verification_status', 'import_batch_id'];

    protected function casts(): array
    {
        return ['allocated_quantity' => 'decimal:3', 'redeemed_quantity' => 'decimal:3'];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(AllocationPeriod::class, 'allocation_period_id');
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Farmer::class);
    }

    public function fertilizer(): BelongsTo
    {
        return $this->belongsTo(Fertilizer::class);
    }

    public function remaining(): string
    {
        return bcsub((string) $this->allocated_quantity, (string) $this->redeemed_quantity, 3);
    }
}
