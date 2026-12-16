<?php

namespace App\Modules\LPG\Services;

use App\Modules\LPG\Models\LpgDistribution;
use App\Modules\LPG\Models\LpgProduct;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LpgReportService
{
    /** @return Collection<int, object> */
    public function daily(string $from, string $to): Collection
    {
        return LpgDistribution::query()
            ->selectRaw('DATE(distributed_at) as tanggal, COUNT(*) as transaksi, SUM(quantity) as tabung, SUM(total) as total')
            ->where('status', 'selesai')
            ->whereBetween('distributed_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->groupByRaw('DATE(distributed_at)')
            ->orderBy('tanggal')
            ->get();
    }

    /** @return Collection<int, object> */
    public function perProduct(string $from, string $to): Collection
    {
        return DB::table('lpg_distributions')
            ->join('lpg_products', 'lpg_products.id', '=', 'lpg_distributions.lpg_product_id')
            ->where('lpg_distributions.status', 'selesai')
            ->whereBetween('distributed_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->selectRaw('lpg_products.name, SUM(lpg_distributions.quantity) as tabung, SUM(lpg_distributions.total) as total')
            ->groupBy('lpg_products.id', 'lpg_products.name')
            ->get();
    }

    /** @return Collection<int, object> */
    public function perFamily(string $from, string $to): Collection
    {
        return DB::table('lpg_quota_usage')
            ->join('families', 'families.id', '=', 'lpg_quota_usage.family_id')
            ->leftJoin('people', 'people.id', '=', 'families.head_person_id')
            ->whereNull('cancelled_at')
            ->whereBetween('lpg_quota_usage.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->selectRaw('COALESCE(people.name, "Kepala keluarga") as kepala, SUM(lpg_quota_usage.quantity) as tabung')
            ->groupBy('people.id', 'people.name')
            ->orderByDesc('tabung')
            ->get();
    }

    /** @return Collection<int, LpgProduct> */
    public function stock(): Collection
    {
        return LpgProduct::query()->get()->each(function (LpgProduct $product) {
            $product->setAttribute('stock_tabung', $product->stock());
        });
    }

    public function cancelled(string $from, string $to): int
    {
        return LpgDistribution::query()
            ->where('status', 'dibatalkan')
            ->whereBetween('cancelled_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->count();
    }
}
