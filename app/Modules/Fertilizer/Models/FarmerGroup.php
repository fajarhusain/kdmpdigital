<?php

namespace App\Modules\Fertilizer\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FarmerGroup extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'village', 'leader_name', 'contact', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function farmers(): HasMany
    {
        return $this->hasMany(Farmer::class);
    }
}
