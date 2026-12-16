<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\BusinessUnit;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * Angka dashboard diambil langsung dari database. Bila belum ada data,
 * yang tampil adalah nol — bukan angka contoh.
 */
class CoreStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        $user = Auth::user();

        if (! $user) {
            return [];
        }

        $stats = [
            Stat::make('Pengguna aktif', (string) User::query()->where('is_active', true)->count())
                ->description('Akun yang dapat mengakses sistem')
                ->color('success'),
        ];

        if ($user->can('dashboard.view_all') || $user->hasRole('super_admin')) {
            $stats[] = Stat::make('Unit usaha', (string) BusinessUnit::query()->count())
                ->description('Minimarket, LPG, pupuk, keuangan');

            $stats[] = Stat::make('Aktivitas tercatat hari ini', (string) AuditLog::query()
                ->whereDate('created_at', today())->count())
                ->description('Audit log');
        }

        return $stats;
    }
}
