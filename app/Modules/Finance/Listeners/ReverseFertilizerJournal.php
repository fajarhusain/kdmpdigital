<?php

namespace App\Modules\Finance\Listeners;

use App\Modules\Fertilizer\Events\FertilizerRedemptionCancelled;
use App\Modules\Finance\Services\FinanceRecorder;

class ReverseFertilizerJournal
{
    public function __construct(private readonly FinanceRecorder $recorder) {}

    public function handle(FertilizerRedemptionCancelled $event): void
    {
        $this->recorder->reverseFertilizer($event->distribution, $event->reason);
    }
}
