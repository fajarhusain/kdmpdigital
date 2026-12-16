<?php

namespace App\Modules\Fertilizer\Services;

use App\Modules\Fertilizer\Models\FarmerAllocation;
use App\Modules\Fertilizer\Models\Fertilizer;
use App\Modules\Fertilizer\Models\FertilizerDistribution;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FertilizerReportService
{
    /** @return Collection<int, object> */
    public function daily(string $from, string $to): Collection
    {
        return FertilizerDistribution::query()
            ->selectRaw('DATE(distributed_at) as tanggal, COUNT(*) as transaksi, SUM(total) as total')
            ->where('status', 'selesai')
            ->whereBetween('distributed_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->groupByRaw('DATE(distributed_at)')
            ->orderBy('tanggal')
            ->get();
    }

    /** @return Collection<int, object> */
    public function perFertilizer(string $from, string $to): Collection
    {
        return DB::table('fertilizer_distribution_items')
            ->join('fertilizer_distributions', 'fertilizer_distributions.id', '=', 'fertilizer_distribution_items.fertilizer_distribution_id')
            ->join('fertilizers', 'fertilizers.id', '=', 'fertilizer_distribution_items.fertilizer_id')
            ->where('fertilizer_distributions.status', 'selesai')
            ->whereBetween('distributed_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->selectRaw('fertilizers.name, fertilizers.unit, SUM(fertilizer_distribution_items.quantity) as jumlah, SUM(fertilizer_distribution_items.subtotal) as total')
            ->groupBy('fertilizers.id', 'fertilizers.name', 'fertilizers.unit')
            ->get();
    }

    /** @return Collection<int, FarmerAllocation> */
    public function allocations(): Collection
    {
        return FarmerAllocation::query()
            ->with(['farmer.person', 'fertilizer', 'period'])
            ->orderByDesc('created_at')
            ->limit(200)
            ->get();
    }

    /** @return Collection<int, Fertilizer> */
    public function stock(): Collection
    {
        return Fertilizer::query()->get()->each(function (Fertilizer $fertilizer) {
            $fertilizer->setAttribute('stock_value', $fertilizer->stock());
        });
    }
}
