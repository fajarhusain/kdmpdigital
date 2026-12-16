<?php

namespace App\Modules\Fertilizer\Providers;

use App\Modules\Fertilizer\Services\AllocationImportService;
use App\Modules\Fertilizer\Services\FarmerService;
use App\Modules\Fertilizer\Services\FertilizerReportService;
use App\Modules\Fertilizer\Services\FertilizerStockService;
use App\Modules\Fertilizer\Services\RedemptionService;
use Illuminate\Support\ServiceProvider;

class FertilizerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FarmerService::class);
        $this->app->singleton(FertilizerStockService::class);
        $this->app->singleton(AllocationImportService::class);
        $this->app->singleton(RedemptionService::class);
        $this->app->singleton(FertilizerReportService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
