<?php

namespace App\Filament\Pages;

use App\Modules\Finance\Services\FinanceReportService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class FinanceReportPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Laporan Keuangan';

    protected static ?string $title = 'Laporan Keuangan';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.finance-report';

    public string $from = '';

    public string $to = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('finance.report.view') ?? false;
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
        $service = app(FinanceReportService::class);

        return [
            'trial' => $service->trialBalance($this->from, $this->to),
            'income' => $service->incomeStatement($this->from, $this->to),
            'cash' => $service->cashFlow($this->from, $this->to),
        ];
    }
}
