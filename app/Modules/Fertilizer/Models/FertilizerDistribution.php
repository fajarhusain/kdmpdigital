<?php

namespace App\Modules\Fertilizer\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FertilizerDistribution extends Model
{
    protected $fillable = ['number', 'farmer_id', 'idempotency_key', 'total', 'status', 'distributed_by', 'distributed_at', 'notes', 'cancelled_at', 'cancelled_by', 'cancellation_reason'];

    protected function casts(): array
    {
        return ['total' => 'decimal:2', 'distributed_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Farmer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FertilizerDistributionItem::class);
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributed_by');
    }
}
