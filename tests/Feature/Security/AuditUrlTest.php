<?php

namespace Tests\Feature\Security;

use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class AuditUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_url_never_contains_query_string(): void
    {
        $this->seed(AccessSeeder::class);

        $request = Request::create('/akun?nik=9999000000000001&token=rahasia', 'GET');

        $logger = app(AuditLogger::class);
        $method = new \ReflectionMethod($logger, 'safeUrl');
        $method->setAccessible(true);

        $safe = $method->invoke($logger, $request);

        $this->assertStringNotContainsString('nik=', $safe);
        $this->assertStringNotContainsString('rahasia', $safe);
        $this->assertSame(url('/akun'), $safe);
    }
}
