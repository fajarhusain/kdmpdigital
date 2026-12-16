<?php

namespace App\Modules\Core\Providers;

use App\Modules\Core\Console\Commands\CheckEnvironmentCommand;
use App\Modules\Core\Console\Commands\GenerateIdentityKeyCommand;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Services\IdentityProtector;
use App\Modules\Core\Services\SettingService;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(IdentityProtector::class, function ($app) {
            return new IdentityProtector(
                $app->make(Encrypter::class),
                config('kdmp.identity.hmac_key'),
                (int) config('kdmp.identity.min_key_bytes', 32),
            );
        });

        $this->app->singleton(AuditLogger::class, function () {
            return new AuditLogger(
                (array) config('kdmp.audit.redacted_keys', []),
                (array) config('kdmp.audit.redacted_suffixes', []),
            );
        });

        $this->app->singleton(SettingService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                CheckEnvironmentCommand::class,
                GenerateIdentityKeyCommand::class,
            ]);
        }
    }
}
