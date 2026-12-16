<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FamilyMember extends Model
{
    public const RELATIONS = [
        'kepala_keluarga', 'istri', 'suami', 'anak', 'orang_tua', 'menantu', 'cucu', 'lainnya',
    ];

    protected $fillable = ['family_id', 'person_id', 'relation', 'is_dependent'];

    protected function casts(): array
    {
        return ['is_dependent' => 'boolean'];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }
}
