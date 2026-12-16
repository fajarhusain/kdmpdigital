<?php

namespace App\Filament\Widgets;

use App\Modules\Core\Models\Family;
use App\Modules\Core\Models\Person;
use App\Modules\Fertilizer\Models\Farmer;
use App\Modules\Fertilizer\Models\FarmerAllocation;
use App\Modules\Fertilizer\Models\FertilizerDistribution;
use App\Modules\Finance\Services\FinanceReportService;
use App\Modules\LPG\Models\LpgDistribution;
use App\Modules\LPG\Models\LpgProduct;
use App\Modules\LPG\Models\LpgRegistration;
use App\Modules\Retail\Models\Product;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * Ringkasan operasional Super Admin. Semua angka berasal dari database;
 * bila belum ada data, yang tampil adalah nol.
 */
class OperationsStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $user = Auth::user();

        if (! $user) {
            return [];
        }

        $allowed = $user->hasRole('super_admin')
            || $user->can('dashboard.view_all')
            || $user->canAny(['retail.report.view', 'lpg.report.view', 'fertilizer.report.view', 'finance.report.view']);

        if (! $allowed) {
            return [];
        }

        $finance = app(FinanceReportService::class);
        $monthStart = now()->startOfMonth()->toDateString();
        $today = now()->toDateString();
        $income = $finance->incomeStatement($monthStart, $today);
        $cash = $finance->cashFlow($monthStart, $today);

        $stats = [
            Stat::make('Warga terdaftar', (string) Person::query()->count())
                ->description(Family::query()->count().' keluarga terdata'),
            Stat::make('Penjualan minimarket (bulan ini)', 'Rp '.number_format((float) $income['total_revenue'], 0, ',', '.')),
            Stat::make('Laba kotor (bulan ini)', 'Rp '.number_format((float) $income['net'], 0, ',', '.')),
            Stat::make('Saldo kas', 'Rp '.number_format((float) $cash['ending'], 0, ',', '.')),
            Stat::make('Registrasi LPG', (string) LpgRegistration::query()->count())
                ->description(LpgRegistration::query()->where('status', 'terverifikasi')->count().' terverifikasi'),
            Stat::make('Distribusi LPG', (string) LpgDistribution::query()->where('status', 'selesai')->count())
                ->description('Stok: '.LpgProduct::query()->get()->sum(fn (LpgProduct $product) => $product->stock()).' tabung'),
            Stat::make('Petani & penebusan', Farmer::query()->count().' petani')
                ->description(FarmerAllocation::query()->count().' alokasi, '.FertilizerDistribution::query()->where('status', 'selesai')->count().' penebusan'),
            Stat::make('Stok menipis', (string) Product::query()->withSum('balances as total_quantity', 'quantity')->get()
                ->filter(fn (Product $product) => bccomp((string) ($product->total_quantity ?? '0'), (string) $product->minimum_stock, 3) <= 0)->count())
                ->description('Produk di bawah stok minimum'),
        ];

        return $stats;
    }
}
