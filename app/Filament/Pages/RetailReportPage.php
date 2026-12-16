<?php

namespace App\Filament\Pages;

use App\Modules\Retail\Services\RetailReportService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class RetailReportPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Laporan Minimarket';

    protected static ?string $title = 'Laporan Minimarket';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.retail-report';

    public string $from = '';

    public string $to = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('retail.report.view') ?? false;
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
        $service = app(RetailReportService::class);

        return [
            'daily' => $service->dailySales($this->from, $this->to),
            'top' => $service->topProducts($this->from, $this->to),
            'profit' => $service->grossProfit($this->from, $this->to),
            'low' => $service->lowStock(),
            'purchases' => $service->purchaseTotal($this->from, $this->to),
            'returns' => $service->returnTotal($this->from, $this->to),
        ];
    }
}
