<?php

namespace App\Modules\PublicPortal\Providers;

use Illuminate\Support\ServiceProvider;

class PublicPortalServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
