<?php

namespace App\Modules\Finance\Listeners;

use App\Modules\Finance\Services\FinanceRecorder;
use App\Modules\Retail\Events\SaleCancelled;

class ReverseSaleJournal
{
    public function __construct(private readonly FinanceRecorder $recorder) {}

    public function handle(SaleCancelled $event): void
    {
        $this->recorder->reverseSale($event->sale, $event->reason);
    }
}
