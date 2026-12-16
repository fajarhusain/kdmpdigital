<?php

namespace App\Modules\Retail\Events;

use App\Modules\Retail\Models\Sale;
use Illuminate\Foundation\Events\Dispatchable;

class SaleCancelled
{
    use Dispatchable;

    public function __construct(public readonly Sale $sale, public readonly string $reason) {}
}
