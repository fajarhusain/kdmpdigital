<?php

namespace Tests\Feature\Core;

use App\Models\User;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensitive_values_are_redacted(): void
    {
        $log = app(AuditLogger::class)->log('uji.redaksi', null, [], [
            'name' => 'Pengguna Uji',
            'password' => 'rahasia-sekali',
            'NIK' => '9999010101000001',
            'nik_encrypted' => 'eyJpdiI6...',
            'nik_hash' => 'abc123',
            'detail' => ['api_key' => 'xyz', 'kota' => 'Pati'],
        ]);

        $values = $log->fresh()->new_values;

        $this->assertSame('Pengguna Uji', $values['name']);
        $this->assertSame(AuditLogger::REDACTED, $values['password']);
        $this->assertSame(AuditLogger::REDACTED, $values['NIK']);
        $this->assertSame(AuditLogger::REDACTED, $values['nik_encrypted']);
        $this->assertSame(AuditLogger::REDACTED, $values['nik_hash']);
        $this->assertSame(AuditLogger::REDACTED, $values['detail']['api_key']);
        $this->assertSame('Pati', $values['detail']['kota']);

        $raw = json_encode($log->fresh()->getAttributes());
        $this->assertStringNotContainsString('rahasia-sekali', $raw);
        $this->assertStringNotContainsString('9999010101000001', $raw);
    }

    public function test_user_creation_is_audited_without_password(): void
    {
        $user = User::factory()->create(['password' => 'kata-sandi-uji-123']);

        $log = AuditLog::query()
            ->where('event', 'user.created')
            ->where('auditable_id', $user->id)
            ->firstOrFail();

        $this->assertSame(AuditLogger::REDACTED, $log->new_values['password']);
        $this->assertSame($user->email, $log->new_values['email']);
    }

    public function test_user_update_records_old_and_new_values(): void
    {
        $user = User::factory()->create(['name' => 'Nama Lama']);
        $user->update(['name' => 'Nama Baru']);

        $log = AuditLog::query()->where('event', 'user.updated')->latest('id')->firstOrFail();

        $this->assertSame(['name' => 'Nama Lama'], $log->old_values);
        $this->assertSame(['name' => 'Nama Baru'], $log->new_values);
    }

    public function test_excluded_columns_do_not_create_audit_entries(): void
    {
        $user = User::factory()->create();
        $before = AuditLog::query()->count();

        $user->forceFill(['last_login_at' => now()])->save();

        $this->assertSame($before, AuditLog::query()->count());
    }

    public function test_audit_log_cannot_be_updated(): void
    {
        $log = app(AuditLogger::class)->log('uji.immutable');

        $this->expectException(LogicException::class);
        $log->update(['event' => 'diubah']);
    }

    public function test_audit_log_cannot_be_deleted(): void
    {
        $log = app(AuditLogger::class)->log('uji.immutable');

        $this->expectException(LogicException::class);
        $log->delete();
    }
}
