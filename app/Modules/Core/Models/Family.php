<?php

namespace App\Modules\Core\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Services\IdentityProtector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Family extends Model
{
    use Auditable;
    use SoftDeletes;

    protected $fillable = [
        'head_person_id',
        'address',
        'village',
        'district',
        'regency',
        'province',
        'verification_status',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'notes',
    ];

    protected $hidden = ['kk_encrypted', 'kk_hash'];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    public function head(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'head_person_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'family_members')
            ->withPivot('relation', 'is_dependent')
            ->withTimestamps();
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(FamilyMember::class);
    }

    public function maskedKk(): string
    {
        $plain = $this->kkNumber();

        return $plain === null ? '' : app(IdentityProtector::class)->mask($plain);
    }

    public function kkNumber(): ?string
    {
        $ciphertext = $this->getRawOriginal('kk_encrypted');

        return is_string($ciphertext)
            ? app(IdentityProtector::class)->decrypt($ciphertext)
            : null;
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'verified';
    }
}
