<?php

namespace Tests\Feature\LPG;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Core\Jobs\ProcessDocumentOcr;
use App\Modules\Core\Models\OcrResult;
use App\Modules\Core\Models\Person;
use App\Modules\Core\Services\DocumentService;
use App\Modules\LPG\Models\LpgQuotaPolicy;
use App\Modules\LPG\Models\LpgRegistration;
use App\Modules\LPG\Services\QuotaPolicyService;
use App\Modules\LPG\Services\RegistrationService;
use App\Services\OCR\OcrManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private RegistrationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccessSeeder::class);
        $this->service = app(RegistrationService::class);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nik' => '9999000000000101',
            'kk_number' => '9999000000000102',
            'name' => 'Pemohon LPG Fiktif',
            'address' => 'Dusun Uji',
            'phone' => '081200000001',
        ], $overrides);
    }

    public function test_registration_creates_person_family_and_number(): void
    {
        $registration = $this->service->register($this->payload());

        $this->assertMatchesRegularExpression('/^LPG-\d{8}-\d{5}$/', $registration->number);
        $this->assertSame('menunggu_verifikasi', $registration->status);
        $this->assertSame(1, Person::query()->count());
        $this->assertSame(1, LpgRegistration::query()->count());
        $this->assertSame('9999********0101', $registration->person->maskedNik());
        $this->assertSame('9999********0102', $registration->family->maskedKk());
    }

    public function test_duplicate_kk_is_rejected(): void
    {
        $this->service->register($this->payload());

        $this->expectException(ValidationException::class);

        $this->service->register($this->payload([
            'nik' => '9999000000000103',
            'name' => 'Anggota Keluarga Lain',
        ]));
    }

    public function test_duplicate_nik_is_rejected(): void
    {
        $this->service->register($this->payload());

        $this->expectException(ValidationException::class);

        $this->service->register($this->payload([
            'kk_number' => '9999000000000104',
        ]));
    }

    public function test_verification_is_manual_and_audited(): void
    {
        $registration = $this->service->register($this->payload());
        $petugas = User::factory()->create();
        $petugas->assignRole('petugas_verifikasi');

        $this->service->verify($registration, $petugas);

        $this->assertTrue($registration->fresh()->isVerified());
        $this->assertDatabaseHas('audit_logs', ['event' => 'lpg.registration.verified']);
    }

    public function test_rejection_requires_reason(): void
    {
        $registration = $this->service->register($this->payload());
        $verifier = User::factory()->create();
        $verifier->assignRole('petugas_verifikasi');

        $this->expectException(ValidationException::class);

        $this->service->reject($registration, $verifier, '  ');
    }

    public function test_ocr_job_processes_document_without_approving_registration(): void
    {
        Storage::fake('local');

        $registration = $this->service->register($this->payload());
        $document = app(DocumentService::class)->store(
            $registration->person,
            UploadedFile::fake()->image('ktp.jpg', 900, 600),
            'ktp',
        );

        (new ProcessDocumentOcr($document->id, 'fake'))->handle(app(OcrManager::class));

        $result = OcrResult::query()->where('document_id', $document->id)->firstOrFail();

        $this->assertSame('selesai', $result->status);
        $this->assertSame('9999000000000001', $result->extracted['nik']);
        $this->assertSame('fake', $result->driver);
        $this->assertNotNull($result->confidence);

        $this->assertSame('menunggu_verifikasi', $registration->fresh()->status);
        $this->assertFalse($registration->fresh()->isVerified());
    }

    public function test_ocr_failure_is_recorded_and_does_not_throw(): void
    {
        Storage::fake('local');

        $registration = $this->service->register($this->payload());
        $document = app(DocumentService::class)->store(
            $registration->person,
            UploadedFile::fake()->image('kk.jpg', 900, 600),
            'kk',
        );

        Storage::disk('local')->delete($document->path);

        (new ProcessDocumentOcr($document->id, 'fake'))->handle(app(OcrManager::class));

        $this->assertDatabaseHas('ocr_results', ['document_id' => $document->id, 'status' => 'gagal']);
    }

    public function test_only_one_quota_policy_is_active(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin_koperasi');

        $service = app(QuotaPolicyService::class);

        $first = $service->activate([
            'name' => 'Kebijakan awal',
            'max_cylinders' => 1,
            'period_days' => 7,
            'starts_at' => now()->toDateString(),
        ], $admin);

        $second = $service->activate([
            'name' => 'Kebijakan baru',
            'max_cylinders' => 2,
            'period_days' => 14,
            'starts_at' => now()->toDateString(),
        ], $admin);

        $this->assertFalse($first->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);
        $this->assertSame(1, LpgQuotaPolicy::query()->where('is_active', true)->count());
        $this->assertSame(2, $service->activeOn()->max_cylinders);
    }

    public function test_quota_policy_rejects_invalid_v_values(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin_koperasi');

        $this->expectException(ValidationException::class);

        app(QuotaPolicyService::class)->activate([
            'max_cylinders' => 0,
            'period_days' => 0,
            'starts_at' => now()->toDateString(),
        ], $admin);
    }
}
