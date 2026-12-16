<?php

namespace Tests\Feature\Core;

use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class SettingServiceTest extends TestCase
{
    use RefreshDatabase;

    private function settings(): SettingService
    {
        return app(SettingService::class);
    }

    public function test_values_keep_their_types(): void
    {
        $this->settings()->set('uji.teks', 'halo');
        $this->settings()->set('uji.angka', 7);
        $this->settings()->set('uji.aktif', false);
        $this->settings()->set('uji.daftar', ['a' => 1]);
        $this->settings()->set('uji.harga', '18000.50', 'decimal');

        $this->assertSame('halo', $this->settings()->get('uji.teks'));
        $this->assertSame(7, $this->settings()->get('uji.angka'));
        $this->assertFalse($this->settings()->get('uji.aktif'));
        $this->assertSame(['a' => 1], $this->settings()->get('uji.daftar'));
        $this->assertSame('18000.50', $this->settings()->get('uji.harga'));
    }

    public function test_default_is_returned_for_unknown_key(): void
    {
        $this->assertSame('bawaan', $this->settings()->get('tidak.ada', 'bawaan'));
    }

    public function test_cache_is_refreshed_after_update(): void
    {
        $this->settings()->set('uji.nilai', 1);
        $this->assertSame(1, $this->settings()->get('uji.nilai'));

        $this->settings()->set('uji.nilai', 2);
        $this->assertSame(2, $this->settings()->get('uji.nilai'));
    }

    public function test_changes_are_audited(): void
    {
        $this->settings()->set('uji.nilai', 1);
        $this->settings()->set('uji.nilai', 2);

        $log = AuditLog::query()->where('event', 'setting.updated')->latest('id')->firstOrFail();

        $this->assertSame(['value' => 1], $log->old_values);
        $this->assertSame(['value' => 2], $log->new_values);
    }

    public function test_key_without_group_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->settings()->get('tanpagrup');
    }
}
