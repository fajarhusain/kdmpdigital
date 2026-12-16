<?php

namespace App\Modules\Finance\Providers;

use App\Modules\Fertilizer\Events\FertilizerRedeemed;
use App\Modules\Fertilizer\Events\FertilizerRedemptionCancelled;
use App\Modules\Finance\Listeners\PostFertilizerJournal;
use App\Modules\Finance\Listeners\PostLpgJournal;
use App\Modules\Finance\Listeners\PostPurchaseJournal;
use App\Modules\Finance\Listeners\PostSaleJournal;
use App\Modules\Finance\Listeners\ReverseFertilizerJournal;
use App\Modules\Finance\Listeners\ReverseLpgJournal;
use App\Modules\Finance\Listeners\ReverseSaleJournal;
use App\Modules\Finance\Services\ExpenseService;
use App\Modules\Finance\Services\FinanceRecorder;
use App\Modules\Finance\Services\FinanceReportService;
use App\Modules\Finance\Services\JournalService;
use App\Modules\Finance\Services\PaymentService;
use App\Modules\LPG\Events\LpgDistributed;
use App\Modules\LPG\Events\LpgDistributionCancelled;
use App\Modules\Retail\Events\PurchaseReceived;
use App\Modules\Retail\Events\SaleCancelled;
use App\Modules\Retail\Events\SaleCompleted;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class FinanceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(JournalService::class);
        $this->app->singleton(FinanceRecorder::class);
        $this->app->singleton(ExpenseService::class);
        $this->app->singleton(PaymentService::class);
        $this->app->singleton(FinanceReportService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        Event::listen(SaleCompleted::class, PostSaleJournal::class);
        Event::listen(SaleCancelled::class, ReverseSaleJournal::class);
        Event::listen(PurchaseReceived::class, PostPurchaseJournal::class);
        Event::listen(LpgDistributed::class, PostLpgJournal::class);
        Event::listen(LpgDistributionCancelled::class, ReverseLpgJournal::class);
        Event::listen(FertilizerRedeemed::class, PostFertilizerJournal::class);
        Event::listen(FertilizerRedemptionCancelled::class, ReverseFertilizerJournal::class);
    }
}
