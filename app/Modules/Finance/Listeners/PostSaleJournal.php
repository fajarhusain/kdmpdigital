<?php

namespace App\Modules\Finance\Listeners;

use App\Modules\Finance\Services\FinanceRecorder;
use App\Modules\Retail\Events\SaleCompleted;

class PostSaleJournal
{
    public function __construct(private readonly FinanceRecorder $recorder) {}

    public function handle(SaleCompleted $event): void
    {
        $this->recorder->recordSale($event->sale);
    }
}
