<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Services\IdentityProtector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Data individu masyarakat. NIK tidak pernah disimpan sebagai plaintext:
 * hanya nik_encrypted (AES APP_KEY) dan nik_hash (HMAC-SHA256).
 */
class Person extends Model
{
    use Auditable;
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'birth_place',
        'birth_date',
        'gender',
        'phone',
        'address',
        'village',
        'district',
        'regency',
        'province',
        'verification_status',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'created_by',
    ];

    protected $hidden = ['nik_encrypted', 'nik_hash'];

    protected array $auditExclude = ['verification_status', 'verified_by', 'verified_at'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function families(): BelongsToMany
    {
        return $this->belongsToMany(Family::class, 'family_members')
            ->withPivot('relation', 'is_dependent')
            ->withTimestamps();
    }

    public function familyMemberships(): HasMany
    {
        return $this->hasMany(FamilyMember::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function changeLogs(): HasMany
    {
        return $this->hasMany(PersonChangeLog::class);
    }

    public function maskedNik(): string
    {
        return $this->nikEncrypted() === null
            ? ''
            : app(IdentityProtector::class)->mask($this->nikEncrypted());
    }

    public function nikEncrypted(): ?string
    {
        $ciphertext = $this->getRawOriginal('nik_encrypted');

        return is_string($ciphertext)
            ? app(IdentityProtector::class)->decrypt($ciphertext)
            : null;
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'verified';
    }
}
