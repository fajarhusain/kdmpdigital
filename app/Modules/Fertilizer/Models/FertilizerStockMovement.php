<?php

namespace App\Modules\Fertilizer\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FertilizerStockMovement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['fertilizer_id', 'type', 'quantity', 'balance_after', 'reference_type', 'reference_id', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'balance_after' => 'decimal:3', 'created_at' => 'datetime'];
    }

    public function fertilizer(): BelongsTo
    {
        return $this->belongsTo(Fertilizer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
