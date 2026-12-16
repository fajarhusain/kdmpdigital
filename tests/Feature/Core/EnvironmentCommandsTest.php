<?php

namespace Tests\Feature\Core;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EnvironmentCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_identity_key_command_writes_key_without_printing_it(): void
    {
        $dir = sys_get_temp_dir().'/kdmp-env-'.bin2hex(random_bytes(4));
        mkdir($dir);
        file_put_contents($dir.'/.env', "APP_NAME=KDMP\n");
        $this->app->useEnvironmentPath($dir);

        $this->artisan('kdmp:identity-key')
            ->doesntExpectOutputToContain('base64:')
            ->assertSuccessful();

        $env = file_get_contents($dir.'/.env');
        $this->assertMatchesRegularExpression('/^KDMP_IDENTITY_HMAC_KEY=base64:[A-Za-z0-9+\/=]{44}$/m', $env);

        // Dijalankan ulang tanpa --force tidak mengganti kunci.
        $this->artisan('kdmp:identity-key')->assertSuccessful();
        $this->assertSame($env, file_get_contents($dir.'/.env'));

        unlink($dir.'/.env');
        rmdir($dir);
    }

    public function test_check_environment_runs(): void
    {
        config(['kdmp.identity.hmac_key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
        Storage::fake((string) config('kdmp.documents.disk'));

        $this->artisan('kdmp:check-environment')
            ->expectsOutputToContain('Pemeriksaan');
    }
}
