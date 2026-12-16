<?php

namespace App\Modules\LPG\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LpgProduct extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'size_kg', 'price', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['size_kg' => 'decimal:2', 'price' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(LpgStockMovement::class);
    }

    public function stock(): int
    {
        $in = $this->movements()->whereIn('type', ['masuk', 'koreksi'])->sum('quantity');
        $out = $this->movements()->where('type', 'keluar')->sum('quantity');

        return (int) $in - (int) $out;
    }
}
