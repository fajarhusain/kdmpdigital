<?php

namespace App\Filament\Pages;

use App\Modules\Fertilizer\Services\FertilizerReportService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class FertilizerReportPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?string $navigationLabel = 'Laporan Pupuk';

    protected static ?string $title = 'Laporan Pupuk Bersubsidi';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 12;

    protected string $view = 'filament.pages.fertilizer-report';

    public string $from = '';

    public string $to = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->canAny(['fertilizer.report.view', 'fertilizer.redemption.create']) ?? false;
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
        $service = app(FertilizerReportService::class);

        return [
            'daily' => $service->daily($this->from, $this->to),
            'fertilizers' => $service->perFertilizer($this->from, $this->to),
            'allocations' => $service->allocations(),
            'stock' => $service->stock(),
        ];
    }
}
