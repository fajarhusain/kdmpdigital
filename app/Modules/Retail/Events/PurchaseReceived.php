<?php

namespace App\Modules\Retail\Events;

use App\Modules\Retail\Models\GoodsReceipt;
use Illuminate\Foundation\Events\Dispatchable;

class PurchaseReceived
{
    use Dispatchable;

    public function __construct(public readonly GoodsReceipt $receipt) {}
}
