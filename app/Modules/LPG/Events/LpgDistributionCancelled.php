<?php

namespace App\Modules\LPG\Events;

use App\Modules\LPG\Models\LpgDistribution;
use Illuminate\Foundation\Events\Dispatchable;

class LpgDistributionCancelled
{
    use Dispatchable;

    public function __construct(public readonly LpgDistribution $distribution, public readonly string $reason) {}
}
