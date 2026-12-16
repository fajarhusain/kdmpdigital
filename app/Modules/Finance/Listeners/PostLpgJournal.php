<?php

namespace App\Modules\Finance\Listeners;

use App\Modules\Finance\Services\FinanceRecorder;
use App\Modules\LPG\Events\LpgDistributed;

class PostLpgJournal
{
    public function __construct(private readonly FinanceRecorder $recorder) {}

    public function handle(LpgDistributed $event): void
    {
        $this->recorder->recordLpg($event->distribution);
    }
}
