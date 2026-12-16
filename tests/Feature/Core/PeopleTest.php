<?php

namespace Tests\Feature\Core;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Core\Models\Person;
use App\Modules\Core\Services\DocumentService;
use App\Modules\Core\Services\FamilyService;
use App\Modules\Core\Services\PersonService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PeopleTest extends TestCase
{
    use RefreshDatabase;

    private PersonService $people;

    private FamilyService $families;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccessSeeder::class);
        $this->people = app(PersonService::class);
        $this->families = app(FamilyService::class);
    }

    private function makePerson(array $data = []): Person
    {
        return $this->people->create(array_merge([
            'nik' => '9999000000000001',
            'name' => 'Warga Fiktif Satu',
            'birth_place' => 'Mangunrekso',
            'birth_date' => '1990-01-01',
            'gender' => 'L',
        ], $data));
    }

    public function test_nik_is_encrypted_and_never_stored_as_plaintext(): void
    {
        $person = $this->makePerson();

        $row = DB::table('people')->where('id', $person->id)->first();

        $this->assertNotSame('9999000000000001', $row->nik_encrypted);
        $this->assertStringNotContainsString('9999000000000001', (string) $row->nik_encrypted);
        $this->assertSame(64, strlen($row->nik_hash));
        $this->assertSame('9999********0001', $person->maskedNik());
        $this->assertArrayNotHasKey('nik_encrypted', $person->toArray());
    }

    public function test_duplicate_nik_is_rejected(): void
    {
        $this->makePerson();

        $this->expectException(ValidationException::class);

        $this->makePerson(['name' => 'Warga Fiktif Lain']);
    }

    public function test_duplicate_kk_is_rejected(): void
    {
        $this->families->create(['kk_number' => '9999000000000002']);

        $this->expectException(ValidationException::class);

        $this->families->create(['kk_number' => '9999000000000002']);
    }

    public function test_family_member_cannot_be_added_twice(): void
    {
        $person = $this->makePerson();
        $family = $this->families->create(['kk_number' => '9999000000000002']);

        $this->families->addMember($family, $person, 'anak', true);

        $this->expectException(ValidationException::class);

        $this->families->addMember($family, $person, 'anak', true);
    }

    public function test_correction_of_identity_requires_reason_and_is_logged(): void
    {
        $person = $this->makePerson();

        try {
            $this->people->update($person, ['name' => 'Nama Baru']);
            $this->fail('Koreksi tanpa alasan seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertSame('Warga Fiktif Satu', $person->fresh()->name);
        }

        $this->people->update($person, ['name' => 'Nama Baru'], 'Salah ketik saat input');

        $this->assertSame('Nama Baru', $person->fresh()->name);
        $this->assertDatabaseHas('person_change_logs', [
            'person_id' => $person->id,
            'reason' => 'Salah ketik saat input',
        ]);
    }

    public function test_verification_is_manual_and_audited(): void
    {
        $person = $this->makePerson();
        $verifier = User::factory()->create();
        $verifier->assignRole('petugas_verifikasi');

        $this->people->verify($person, $verifier);

        $this->assertTrue($person->fresh()->isVerified());
        $this->assertDatabaseHas('audit_logs', ['event' => 'person.verified', 'auditable_id' => $person->id]);
    }

    public function test_search_by_name_and_exact_nik(): void
    {
        $person = $this->makePerson();

        $this->assertSame(1, $this->people->search('Fiktif')->count());
        $this->assertSame(1, $this->people->search('9999-0000-0000-0001')->count());
        $this->assertSame(0, $this->people->search('Tidak Ada')->count());
    }

    public function test_citizen_can_only_view_own_person_record(): void
    {
        $ownerUser = User::factory()->create();
        $ownerUser->assignRole('masyarakat');
        $otherUser = User::factory()->create();
        $otherUser->assignRole('masyarakat');

        $own = $this->makePerson(['user_id' => $ownerUser->id]);
        $other = $this->makePerson(['nik' => '9999000000000003', 'user_id' => $otherUser->id]);

        $this->assertTrue($ownerUser->can('view', $own));
        $this->assertFalse($ownerUser->can('view', $other));
    }

    public function test_document_is_stored_privately_and_signed_url_enforces_authorization(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $ownerUser = User::factory()->create();
        $ownerUser->assignRole('masyarakat');
        $stranger = User::factory()->create();
        $stranger->assignRole('masyarakat');
        $staff = User::factory()->create();
        $staff->assignRole('petugas_verifikasi');

        $person = $this->makePerson(['user_id' => $ownerUser->id]);

        $document = app(DocumentService::class)->store(
            $person,
            UploadedFile::fake()->image('ktp.jpg', 800, 500),
            'ktp',
            $ownerUser,
        );

        Storage::disk('local')->assertExists($document->path);
        Storage::disk('public')->assertMissing($document->path);
        $this->assertSame(64, strlen($document->sha256));

        $url = $document->temporaryUrl();

        $this->actingAs($ownerUser)->get($url)->assertSuccessful();
        $this->actingAs($staff)->get($url)->assertSuccessful();
        $this->actingAs($stranger)->get($url)->assertForbidden();

        $unsigned = route('documents.show', ['document' => $document->id]);
        $this->actingAs($staff)->get($unsigned)->assertForbidden();
    }

    public function test_unsafe_document_type_is_rejected(): void
    {
        Storage::fake('local');

        $person = $this->makePerson();

        $this->expectException(ValidationException::class);

        app(DocumentService::class)->store(
            $person,
            UploadedFile::fake()->create('virus.php', 10, 'application/x-php'),
            'ktp',
        );
    }
}
