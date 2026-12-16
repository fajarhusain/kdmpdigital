<?php

namespace App\Modules\Fertilizer\Events;

use App\Modules\Fertilizer\Models\FertilizerDistribution;
use Illuminate\Foundation\Events\Dispatchable;

class FertilizerRedeemed
{
    use Dispatchable;

    public function __construct(public readonly FertilizerDistribution $distribution) {}
}
