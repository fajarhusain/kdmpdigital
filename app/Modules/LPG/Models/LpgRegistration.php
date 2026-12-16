<?php

namespace App\Modules\LPG\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Models\Family;
use App\Modules\Core\Models\Person;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LpgRegistration extends Model
{
    use Auditable;

    protected $fillable = ['number', 'person_id', 'family_id', 'address', 'phone', 'status', 'submitted_at', 'verified_by', 'verified_at', 'rejection_reason', 'notes'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'verified_at' => 'datetime'];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isVerified(): bool
    {
        return $this->status === 'terverifikasi';
    }
}
