<?php

namespace App\Modules\Core\Providers;

use App\Modules\Core\Console\Commands\BackupDatabaseCommand;
use App\Modules\Core\Console\Commands\CheckEnvironmentCommand;
use App\Modules\Core\Console\Commands\CreateSuperAdminCommand;
use App\Modules\Core\Console\Commands\GenerateIdentityKeyCommand;
use App\Modules\Core\Console\Commands\RestoreDatabaseCommand;
use App\Modules\Core\Listeners\PreventInactiveLogin;
use App\Modules\Core\Listeners\RecordLoginHistory;
use App\Modules\Core\Models\Document;
use App\Modules\Core\Models\Person;
use App\Modules\Core\Policies\DocumentPolicy;
use App\Modules\Core\Policies\PersonPolicy;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Services\IdentityProtector;
use App\Modules\Core\Services\SettingService;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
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
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        Gate::policy(Person::class, PersonPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);

        Event::listen(Attempting::class, PreventInactiveLogin::class);
        Event::listen(Login::class, [RecordLoginHistory::class, 'handleLogin']);
        Event::listen(Failed::class, [RecordLoginHistory::class, 'handleFailed']);

        Gate::before(function ($user, string $ability) {
            return $user->hasRole('super_admin') ? true : null;
        });

        if ($this->app->runningInConsole()) {
            $this->commands([
                CheckEnvironmentCommand::class,
                CreateSuperAdminCommand::class,
                BackupDatabaseCommand::class,
                RestoreDatabaseCommand::class,
                GenerateIdentityKeyCommand::class,
            ]);
        }
    }
}
