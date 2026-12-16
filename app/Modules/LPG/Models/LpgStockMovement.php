<?php

namespace App\Modules\LPG\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LpgStockMovement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['lpg_product_id', 'type', 'quantity', 'balance_after', 'reference_type', 'reference_id', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'balance_after' => 'integer', 'created_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(LpgProduct::class, 'lpg_product_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
