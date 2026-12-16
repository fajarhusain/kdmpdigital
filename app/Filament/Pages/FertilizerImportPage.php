<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Modules\Fertilizer\Services\AllocationImportService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;

class FertilizerImportPage extends Page
{
    use WithFileUploads;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?string $navigationLabel = 'Impor Alokasi Pupuk';

    protected static ?string $title = 'Impor Alokasi Pupuk dari CSV';

    protected static string|\UnitEnum|null $navigationGroup = 'Pupuk';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.fertilizer-import';

    public $file = null;

    public string $source = '';

    /** @var array{header:array,rows:array,total:int,ok:int,failed:int}|null */
    public ?array $previewData = null;

    public ?string $storedPath = null;

    public ?string $storedName = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('fertilizer.allocation.view') || (auth()->user()?->can('fertilizer.farmer.manage') ?? false);
    }

    public function preview(AllocationImportService $service): void
    {
        $this->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:4096'],
            'source' => ['required', 'string', 'max:150'],
        ]);

        $path = $this->file->getRealPath();
        $this->storedName = $this->file->getClientOriginalName();
        $this->previewData = $service->preview($path);

        $this->storedPath = $this->file->storeAs('imports', uniqid('alokasi-', true).'.csv', ['disk' => 'local']);
    }

    public function commit(AllocationImportService $service): void
    {
        if ($this->previewData === null || $this->storedPath === null) {
            Notification::make()->title('Lakukan pratinjau terlebih dahulu.')->danger()->send();

            return;
        }

        /** @var User $user */
        $user = auth()->user();

        $batch = $service->commit(
            $this->previewData,
            (string) $this->storedName,
            $this->source,
            $user,
        );

        Notification::make()
            ->title('Impor selesai')
            ->body("Berhasil: {$batch->rows_imported}, gagal: {$batch->rows_failed} dari {$batch->rows_total} baris.")
            ->status($batch->rows_failed > 0 ? 'warning' : 'success')
            ->send();

        $this->reset(['file', 'previewData', 'storedPath', 'storedName', 'source']);
    }

    public function downloadFailed(): void
    {
        if ($this->previewData === null) {
            return;
        }

        $lines = ['baris;pesan'];

        foreach ($this->previewData['rows'] as $row) {
            if ($row['status'] !== 'ok') {
                $lines[] = $row['line'].';'.implode(' | ', $row['messages']);
            }
        }

        $name = 'baris-gagal-'.now()->format('YmdHis').'.csv';
        Storage::disk('local')->put('imports/'.$name, implode(PHP_EOL, $lines));

        Notification::make()
            ->title('Laporan baris gagal disimpan di storage privat')
            ->body("Lokasi: imports/{$name}")
            ->success()
            ->send();
    }
}
