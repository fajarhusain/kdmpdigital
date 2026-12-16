<?php

namespace App\Modules\Fertilizer\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Fertilizer extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'unit', 'price', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(FertilizerStockMovement::class);
    }

    public function stock(): string
    {
        $in = $this->movements()->whereIn('type', ['masuk', 'koreksi'])->sum('quantity');
        $out = $this->movements()->where('type', 'keluar')->sum('quantity');

        return bcsub((string) $in, (string) $out, 3);
    }
}
