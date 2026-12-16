<?php

namespace App\Modules\Finance\Listeners;

use App\Modules\Fertilizer\Events\FertilizerRedeemed;
use App\Modules\Finance\Services\FinanceRecorder;

class PostFertilizerJournal
{
    public function __construct(private readonly FinanceRecorder $recorder) {}

    public function handle(FertilizerRedeemed $event): void
    {
        $this->recorder->recordFertilizer($event->distribution);
    }
}
