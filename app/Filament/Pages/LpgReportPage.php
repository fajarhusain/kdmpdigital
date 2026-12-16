<?php

namespace App\Filament\Pages;

use App\Modules\LPG\Services\LpgReportService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class LpgReportPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    protected static ?string $navigationLabel = 'Laporan LPG';

    protected static ?string $title = 'Laporan Distribusi LPG';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 11;

    protected string $view = 'filament.pages.lpg-report';

    public string $from = '';

    public string $to = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->canAny(['lpg.report.view', 'lpg.distribution.create']) ?? false;
    }

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->toDateString();
    }

    public function apply(): void
    {
        $this->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);
    }

    /** @return array<string, mixed> */
    public function getReportProperty(): array
    {
        $service = app(LpgReportService::class);

        return [
            'daily' => $service->daily($this->from, $this->to),
            'products' => $service->perProduct($this->from, $this->to),
            'families' => $service->perFamily($this->from, $this->to),
            'stock' => $service->stock(),
            'cancelled' => $service->cancelled($this->from, $this->to),
        ];
    }
}
