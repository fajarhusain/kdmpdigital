<?php

namespace App\Modules\Fertilizer\Services;

use App\Models\User;
use App\Modules\Core\Models\Person;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Services\PersonService;
use App\Modules\Fertilizer\Models\Farmer;
use App\Modules\Fertilizer\Models\FarmerGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FarmerService
{
    public function __construct(
        private readonly PersonService $people,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $actor = null): Farmer
    {
        $nik = (string) ($data['nik'] ?? '');

        if ($nik === '') {
            throw ValidationException::withMessages(['nik' => 'NIK petani wajib diisi.']);
        }

        return DB::transaction(function () use ($data, $nik, $actor): Farmer {
            $person = $this->people->findByNik($nik);

            if ($person === null) {
                $person = $this->people->create([
                    'nik' => $nik,
                    'name' => $data['name'] ?? '',
                    'phone' => $data['phone'] ?? null,
                    'address' => $data['address'] ?? null,
                    'village' => $data['village'] ?? null,
                    'district' => $data['district'] ?? null,
                    'regency' => $data['regency'] ?? null,
                ], $actor);
            }

            if (Farmer::query()->where('person_id', $person->getKey())->exists()) {
                throw ValidationException::withMessages(['nik' => 'NIK ini sudah terdaftar sebagai petani.']);
            }

            $group = null;

            if (! empty($data['farmer_group_id'])) {
                $group = FarmerGroup::query()->findOrFail($data['farmer_group_id']);
            }

            $farmer = Farmer::create([
                'person_id' => $person->getKey(),
                'farmer_group_id' => $group?->getKey(),
                'registration_number' => $data['registration_number'] ?? null,
                'erdkk_reference' => $data['erdkk_reference'] ?? null,
                'phone' => $data['phone'] ?? $person->phone,
                'verification_status' => 'menunggu',
                'notes' => $data['notes'] ?? null,
            ]);

            $this->audit->log('farmer.created', $farmer, [], ['person_id' => $person->getKey()], 'Data petani dibuat', $actor?->getKey());

            return $farmer->fresh(['person', 'group']);
        });
    }

    public function verify(Farmer $farmer, User $verifier): Farmer
    {
        $farmer->forceFill([
            'verification_status' => 'terverifikasi',
            'verified_by' => $verifier->getKey(),
            'verified_at' => now(),
            'rejection_reason' => null,
        ])->save();

        $this->audit->log('farmer.verified', $farmer, [], ['verification_status' => 'terverifikasi'], 'Petani terverifikasi', $verifier->getKey());

        return $farmer;
    }

    public function reject(Farmer $farmer, User $verifier, string $reason): Farmer
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan penolakan wajib diisi.']);
        }

        $farmer->forceFill([
            'verification_status' => 'ditolak',
            'verified_by' => $verifier->getKey(),
            'verified_at' => now(),
            'rejection_reason' => $reason,
        ])->save();

        $this->audit->log('farmer.rejected', $farmer, [], ['rejection_reason' => $reason], 'Petani ditolak', $verifier->getKey());

        return $farmer;
    }

    public function person(Farmer $farmer): Person
    {
        return $farmer->person;
    }
}
