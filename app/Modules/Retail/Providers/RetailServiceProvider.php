<?php

namespace App\Modules\Retail\Providers;

use App\Modules\Retail\Models\Sale;
use App\Modules\Retail\Policies\SalePolicy;
use App\Modules\Retail\Services\InventoryService;
use App\Modules\Retail\Services\PurchaseService;
use App\Modules\Retail\Services\RetailReportService;
use App\Modules\Retail\Services\SaleService;
use App\Modules\Retail\Services\SalesReturnService;
use App\Modules\Retail\Services\StockOpnameService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class RetailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(InventoryService::class);
        $this->app->singleton(SaleService::class);
        $this->app->singleton(SalesReturnService::class);
        $this->app->singleton(PurchaseService::class);
        $this->app->singleton(StockOpnameService::class);
        $this->app->singleton(RetailReportService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        Gate::policy(Sale::class, SalePolicy::class);
    }
}
