<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use App\Modules\Core\Models\Family;
use App\Modules\Core\Models\Person;
use App\Modules\Core\Models\PersonChangeLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Logika data individu & keluarga. Semua NIK/KK masuk melalui layanan ini
 * agar enkripsi, blind index, deteksi duplikasi, dan audit konsisten.
 */
class PersonService
{
    public function __construct(
        private readonly IdentityProtector $identity,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $actor = null): Person
    {
        $nik = $this->identity->normalize(IdentityProtector::TYPE_NIK, (string) ($data['nik'] ?? ''));
        $hash = $this->identity->blindIndex(IdentityProtector::TYPE_NIK, $nik);

        if (Person::withTrashed()->where('nik_hash', $hash)->exists()) {
            throw ValidationException::withMessages([
                'nik' => 'NIK sudah terdaftar pada data lain.',
            ]);
        }

        unset($data['nik']);

        return DB::transaction(function () use ($data, $nik, $hash, $actor): Person {
            $person = new Person($data);
            $person->nik_encrypted = $this->identity->encrypt(IdentityProtector::TYPE_NIK, $nik);
            $person->nik_hash = $hash;
            $person->created_by = $actor?->getKey();
            $person->save();

            return $person;
        });
    }

    /**
     * Koreksi data. Perubahan identitas wajib disertai alasan dan tercatat
     * di person_change_logs (nilai sensitif dalam bentuk tersamar).
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Person $person, array $data, ?string $reason = null, ?User $actor = null): Person
    {
        $changes = [];
        $pending = [];
        $statusFields = ['verification_status', 'verified_by', 'verified_at', 'rejection_reason'];
        $newNikEncrypted = null;
        $newNikHash = null;

        foreach ($data as $field => $value) {
            if (in_array($field, $statusFields, true)) {
                continue;
            }

            if ($field === 'nik') {
                $newNik = $this->identity->normalize(IdentityProtector::TYPE_NIK, (string) $value);
                $hash = $this->identity->blindIndex(IdentityProtector::TYPE_NIK, $newNik);

                if ($hash === $person->nik_hash) {
                    continue;
                }

                if (Person::withTrashed()->where('nik_hash', $hash)->exists()) {
                    throw ValidationException::withMessages(['nik' => 'NIK sudah terdaftar pada data lain.']);
                }

                $changes['nik'] = ['dari' => $person->maskedNik(), 'menjadi' => $this->identity->mask($newNik)];
                $newNikEncrypted = $this->identity->encrypt(IdentityProtector::TYPE_NIK, $newNik);
                $newNikHash = $hash;

                continue;
            }

            if (! $person->isFillable($field)) {
                continue;
            }

            $current = $person->getAttribute($field);

            if ($current instanceof \DateTimeInterface) {
                $current = $current->format('Y-m-d');
            }

            if ((string) $current === (string) $value) {
                continue;
            }

            $changes[$field] = ['dari' => $current, 'menjadi' => $value];
            $pending[$field] = $value;
        }

        if ($changes === []) {
            return $person;
        }

        $identityFields = array_intersect(array_keys($changes), ['nik', 'name', 'birth_place', 'birth_date']);

        if ($identityFields !== [] && ! filled($reason)) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan koreksi wajib diisi untuk perubahan data identitas.',
            ]);
        }

        return DB::transaction(function () use ($person, $pending, $changes, $reason, $actor, $newNikEncrypted, $newNikHash): Person {
            foreach ($pending as $field => $value) {
                $person->setAttribute($field, $value);
            }

            if ($newNikEncrypted !== null) {
                $person->nik_encrypted = $newNikEncrypted;
                $person->nik_hash = $newNikHash;
            }

            $person->save();

            PersonChangeLog::create([
                'person_id' => $person->getKey(),
                'changed_by' => $actor?->getKey(),
                'action' => 'koreksi',
                'reason' => (string) ($reason ?? 'Perubahan data'),
                'changes' => $changes,
            ]);

            $this->audit->log(
                'person.corrected',
                $person,
                ['changes' => array_keys($changes)],
                ['reason' => (string) ($reason ?? 'Perubahan data')],
                'Koreksi data pribadi',
            );

            return $person;
        });
    }

    public function verify(Person $person, User $verifier): Person
    {
        $person->forceFill([
            'verification_status' => 'verified',
            'verified_by' => $verifier->getKey(),
            'verified_at' => now(),
            'rejection_reason' => null,
        ])->save();

        $this->audit->log('person.verified', $person, [], ['verification_status' => 'verified'], 'Data terverifikasi');

        return $person;
    }

    public function reject(Person $person, User $verifier, string $reason): Person
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        $person->forceFill([
            'verification_status' => 'rejected',
            'verified_by' => $verifier->getKey(),
            'verified_at' => now(),
            'rejection_reason' => $reason,
        ])->save();

        $this->audit->log('person.rejected', $person, [], ['rejection_reason' => $reason], 'Data ditolak');

        return $person;
    }

    public function findByNik(string $nik): ?Person
    {
        $hash = $this->identity->blindIndex(IdentityProtector::TYPE_NIK, $nik);

        return Person::query()->where('nik_hash', $hash)->first();
    }

    /**
     * Pencarian berdasarkan nama (sebagian) atau NIK persis.
     *
     * @return Builder<Person>
     */
    public function search(?string $term): Builder
    {
        $query = Person::query();

        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        if (preg_match('/^\d{16}$/', preg_replace('/[\s.\-]/', '', $term) ?? '')) {
            $hash = $this->identity->blindIndex(IdentityProtector::TYPE_NIK, $term);

            return $query->where('nik_hash', $hash);
        }

        return $query->where('name', 'like', '%'.$term.'%');
    }

    public function familyOf(Person $person): ?Family
    {
        return $person->families()->first();
    }
}
