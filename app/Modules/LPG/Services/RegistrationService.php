<?php

namespace App\Modules\LPG\Services;

use App\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Services\FamilyService;
use App\Modules\Core\Services\PersonService;
use App\Modules\LPG\Models\LpgRegistration;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationService
{
    public function __construct(
        private readonly PersonService $people,
        private readonly FamilyService $families,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function register(array $data, ?User $actor = null): LpgRegistration
    {
        $nik = (string) ($data['nik'] ?? '');
        $kkNumber = (string) ($data['kk_number'] ?? '');

        if ($nik === '' || $kkNumber === '') {
            throw ValidationException::withMessages([
                'nik' => 'NIK dan nomor KK wajib diisi untuk registrasi LPG.',
            ]);
        }

        return DB::transaction(function () use ($data, $nik, $kkNumber, $actor): LpgRegistration {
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
                    'province' => $data['province'] ?? null,
                ], $actor);
            }

            $family = $this->families->findByKk($kkNumber);

            if ($family === null) {
                $family = $this->families->create([
                    'kk_number' => $kkNumber,
                    'head_person_id' => $person->getKey(),
                    'address' => $data['address'] ?? null,
                    'village' => $data['village'] ?? null,
                    'district' => $data['district'] ?? null,
                    'regency' => $data['regency'] ?? null,
                    'province' => $data['province'] ?? null,
                ], $actor?->getKey());
            }

            $existing = LpgRegistration::query()
                ->where(fn ($query) => $query
                    ->where('person_id', $person->getKey())
                    ->orWhere('family_id', $family->getKey()))
                ->first();

            if ($existing !== null) {
                throw ValidationException::withMessages([
                    'kk_number' => 'NIK atau nomor KK ini sudah memiliki registrasi LPG ('.$existing->number.').',
                ]);
            }

            $registration = LpgRegistration::create([
                'number' => 'TMP-'.uniqid(),
                'person_id' => $person->getKey(),
                'family_id' => $family->getKey(),
                'address' => $data['address'] ?? $person->address,
                'phone' => $data['phone'] ?? $person->phone,
                'status' => 'menunggu_verifikasi',
                'submitted_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            $registration->forceFill([
                'number' => 'LPG-'.now()->format('Ymd').'-'.str_pad((string) $registration->getKey(), 5, '0', STR_PAD_LEFT),
            ])->save();

            $this->audit->log('lpg.registration.created', $registration, [], [
                'number' => $registration->number,
                'status' => $registration->status,
            ], 'Registrasi LPG dibuat', $actor?->getKey());

            return $registration->fresh(['person', 'family']);
        });
    }

    public function verify(LpgRegistration $registration, User $verifier): LpgRegistration
    {
        if ($registration->status === 'terverifikasi') {
            throw ValidationException::withMessages(['status' => 'Registrasi ini sudah terverifikasi.']);
        }

        $registration->forceFill([
            'status' => 'terverifikasi',
            'verified_by' => $verifier->getKey(),
            'verified_at' => now(),
            'rejection_reason' => null,
        ])->save();

        $this->audit->log('lpg.registration.verified', $registration, [], ['status' => 'terverifikasi'], 'Registrasi LPG diverifikasi', $verifier->getKey());

        return $registration;
    }

    public function reject(LpgRegistration $registration, User $verifier, string $reason): LpgRegistration
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan penolakan wajib diisi.']);
        }

        $registration->forceFill([
            'status' => 'ditolak',
            'verified_by' => $verifier->getKey(),
            'verified_at' => now(),
            'rejection_reason' => $reason,
        ])->save();

        $this->audit->log('lpg.registration.rejected', $registration, [], ['rejection_reason' => $reason], 'Registrasi LPG ditolak', $verifier->getKey());

        return $registration;
    }
}
