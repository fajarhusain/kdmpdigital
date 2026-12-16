<?php

namespace App\Modules\Fertilizer\Models;

use App\Models\User;
use App\Modules\Core\Models\Person;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Farmer extends Model
{
    use SoftDeletes;

    protected $fillable = ['person_id', 'farmer_group_id', 'registration_number', 'erdkk_reference', 'phone', 'verification_status', 'verified_by', 'verified_at', 'rejection_reason', 'notes'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(FarmerGroup::class, 'farmer_group_id');
    }

    public function lands(): HasMany
    {
        return $this->hasMany(FarmerLand::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(FarmerAllocation::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'terverifikasi';
    }
}
