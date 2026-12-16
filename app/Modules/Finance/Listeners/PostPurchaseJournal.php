<?php

namespace App\Modules\Finance\Listeners;

use App\Modules\Finance\Services\FinanceRecorder;
use App\Modules\Retail\Events\PurchaseReceived;

class PostPurchaseJournal
{
    public function __construct(private readonly FinanceRecorder $recorder) {}

    public function handle(PurchaseReceived $event): void
    {
        $this->recorder->recordPurchase($event->receipt);
    }
}
