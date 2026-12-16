<?php

namespace App\Modules\LPG\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LpgDistribution extends Model
{
    protected $fillable = ['number', 'registration_id', 'lpg_product_id', 'quantity', 'unit_price', 'total', 'idempotency_key', 'status', 'distributed_by', 'distributed_at', 'notes', 'proof_path', 'cancelled_at', 'cancelled_by', 'cancellation_reason'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_price' => 'decimal:2', 'total' => 'decimal:2', 'distributed_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(LpgRegistration::class, 'registration_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(LpgProduct::class, 'lpg_product_id');
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributed_by');
    }

    public function usage(): HasMany
    {
        return $this->hasMany(LpgQuotaUsage::class);
    }
}
