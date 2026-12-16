<?php

namespace App\Filament\Resources\People\RelationManagers;

use App\Modules\Core\Models\Document;
use App\Modules\Core\Services\DocumentService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $title = 'Dokumen Identitas';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('original_name')
            ->columns([
                TextColumn::make('type')->label('Jenis')->badge(),
                TextColumn::make('original_name')->label('Nama berkas')->limit(40),
                TextColumn::make('size')->label('Ukuran')->formatStateUsing(fn (int $state): string => number_format($state / 1024, 0).' KB'),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('created_at')->label('Diunggah')->dateTime('d M Y H:i'),
            ])
            ->headerActions([
                Action::make('upload')
                    ->label('Unggah Dokumen')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->visible(fn (): bool => auth()->user()?->can('people.create') || auth()->user()?->can('people.update'))
                    ->form([
                        Select::make('type')->label('Jenis dokumen')
                            ->options(['ktp' => 'KTP', 'kk' => 'Kartu Keluarga', 'lainnya' => 'Lainnya'])
                            ->required(),
                        FileUpload::make('file')
                            ->label('Berkas (JPG/PNG/PDF, maks 4 MB)')
                            ->storeFiles(false)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $person = $this->getOwnerRecord();

                        app(DocumentService::class)->store($person, $data['file'], $data['type'], auth()->user());
                    }),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('Buka')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (Document $record): string => $record->temporaryUrl())
                    ->openUrlInNewTab(),
            ]);
    }
}
