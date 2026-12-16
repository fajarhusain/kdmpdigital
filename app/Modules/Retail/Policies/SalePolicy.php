<?php

namespace App\Modules\Retail\Policies;

use App\Models\User;
use App\Modules\Retail\Models\Sale;

class SalePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('retail.sale.view');
    }

    public function view(User $user, Sale $sale): bool
    {
        return $user->can('retail.sale.view');
    }
}
