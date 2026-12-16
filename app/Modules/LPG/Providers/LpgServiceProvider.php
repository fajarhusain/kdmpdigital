<?php

namespace App\Modules\LPG\Providers;

use App\Modules\LPG\Services\DistributionService;
use App\Modules\LPG\Services\LpgReportService;
use App\Modules\LPG\Services\LpgStockService;
use App\Modules\LPG\Services\QuotaPolicyService;
use App\Modules\LPG\Services\RegistrationService;
use Illuminate\Support\ServiceProvider;

class LpgServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RegistrationService::class);
        $this->app->singleton(QuotaPolicyService::class);
        $this->app->singleton(LpgStockService::class);
        $this->app->singleton(DistributionService::class);
        $this->app->singleton(LpgReportService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
