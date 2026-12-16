<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use App\Modules\Core\Models\Family;
use App\Modules\Core\Models\FamilyMember;
use App\Modules\Core\Models\Person;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FamilyService
{
    public function __construct(
        private readonly IdentityProtector $identity,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?int $actorId = null): Family
    {
        $kk = $this->identity->normalize(IdentityProtector::TYPE_KK, (string) ($data['kk_number'] ?? ''));
        $hash = $this->identity->blindIndex(IdentityProtector::TYPE_KK, $kk);

        if (Family::withTrashed()->where('kk_hash', $hash)->exists()) {
            throw ValidationException::withMessages([
                'kk_number' => 'Nomor KK sudah terdaftar pada data lain.',
            ]);
        }

        unset($data['kk_number']);

        return DB::transaction(function () use ($data, $kk, $hash, $actorId): Family {
            $family = new Family($data);
            $family->kk_encrypted = $this->identity->encrypt(IdentityProtector::TYPE_KK, $kk);
            $family->kk_hash = $hash;
            $family->save();

            $this->audit->log('family.created', $family, [], ['kk' => $this->identity->mask($kk)], 'Keluarga ditambahkan', $actorId);

            if (! empty($data['head_person_id'])) {
                $this->setHead($family, Person::query()->findOrFail($data['head_person_id']), $actorId);
            }

            return $family;
        });
    }

    public function findByKk(string $kkNumber): ?Family
    {
        $hash = $this->identity->blindIndex(IdentityProtector::TYPE_KK, $kkNumber);

        return Family::query()->where('kk_hash', $hash)->first();
    }

    public function addMember(Family $family, Person $person, string $relation, bool $isDependent = false, ?int $actorId = null): FamilyMember
    {
        if (! in_array($relation, FamilyMember::RELATIONS, true)) {
            throw ValidationException::withMessages(['relation' => 'Hubungan keluarga tidak dikenal.']);
        }

        if ($family->memberships()->where('person_id', $person->getKey())->exists()) {
            throw ValidationException::withMessages(['person_id' => 'Orang ini sudah menjadi anggota keluarga tersebut.']);
        }

        return DB::transaction(function () use ($family, $person, $relation, $isDependent, $actorId): FamilyMember {
            $member = $family->memberships()->create([
                'person_id' => $person->getKey(),
                'relation' => $relation,
                'is_dependent' => $isDependent,
            ]);

            $this->audit->log('family.member.added', $family, [], [
                'person_id' => $person->getKey(),
                'relation' => $relation,
            ], 'Anggota keluarga ditambahkan', $actorId);

            return $member;
        });
    }

    public function setHead(Family $family, Person $person, ?int $actorId = null): Family
    {
        return DB::transaction(function () use ($family, $person, $actorId): Family {
            $family->forceFill(['head_person_id' => $person->getKey()])->save();

            if (! $family->memberships()->where('person_id', $person->getKey())->exists()) {
                $this->addMember($family, $person, 'kepala_keluarga', false, $actorId);
            }

            return $family;
        });
    }

    public function verify(Family $family, User $verifier): Family
    {
        $family->forceFill([
            'verification_status' => 'verified',
            'verified_by' => $verifier->getKey(),
            'verified_at' => now(),
            'rejection_reason' => null,
        ])->save();

        $this->audit->log('family.verified', $family, [], ['verification_status' => 'verified'], 'Keluarga terverifikasi');

        return $family;
    }
}
