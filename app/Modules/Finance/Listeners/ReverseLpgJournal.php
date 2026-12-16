<?php

namespace App\Modules\Finance\Listeners;

use App\Modules\Finance\Services\FinanceRecorder;
use App\Modules\LPG\Events\LpgDistributionCancelled;

class ReverseLpgJournal
{
    public function __construct(private readonly FinanceRecorder $recorder) {}

    public function handle(LpgDistributionCancelled $event): void
    {
        $this->recorder->reverseLpg($event->distribution, $event->reason);
    }
}
