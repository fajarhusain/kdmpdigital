<?php

namespace App\Modules\Retail\Http\Controllers;

use App\Modules\Retail\Models\Sale;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class ReceiptController
{
    public function __invoke(Sale $sale): View
    {
        Gate::authorize('viewAny', Sale::class);

        $sale->load(['items.product', 'payments', 'cashier', 'warehouse']);

        return view('retail.receipt', ['sale' => $sale]);
    }
}
