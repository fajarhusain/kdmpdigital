<?php

namespace App\Filament\Resources\FarmerAllocations;

use App\Filament\Resources\FarmerAllocations\Pages\ListFarmerAllocations;
use App\Modules\Fertilizer\Models\FarmerAllocation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FarmerAllocationResource extends Resource
{
    protected static ?string $model = FarmerAllocation::class;

    protected static ?string $navigationLabel = 'Alokasi Pupuk';

    protected static ?string $modelLabel = 'Alokasi';

    protected static ?string $pluralModelLabel = 'Alokasi Pupuk';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|\UnitEnum|null $navigationGroup = 'Pupuk';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['farmer.person', 'fertilizer', 'period']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('farmer.person.name')->label('Petani')->searchable(),
                TextColumn::make('period.name')->label('Periode'),
                TextColumn::make('fertilizer.name')->label('Pupuk'),
                TextColumn::make('allocated_quantity')->label('Alokasi')->numeric(decimalPlaces: 3),
                TextColumn::make('redeemed_quantity')->label('Ditebus')->numeric(decimalPlaces: 3),
                TextColumn::make('remaining')->label('Sisa')->state(fn (FarmerAllocation $record): string => $record->remaining())->numeric(decimalPlaces: 3),
                TextColumn::make('verification_status')->label('Verifikasi')->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'terverifikasi' => 'success', 'ditolak' => 'danger', default => 'warning',
                    }),
                TextColumn::make('source')->label('Sumber')->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('verification_status')->label('Verifikasi')
                    ->options(['menunggu' => 'Menunggu', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak']),
                SelectFilter::make('allocation_period_id')->label('Periode')->relationship('period', 'name'),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label('Verifikasi')->color('success')->requiresConfirmation()
                    ->visible(fn (FarmerAllocation $record): bool => $record->verification_status !== 'terverifikasi'
                        && (auth()->user()?->can('fertilizer.allocation.view') ?? false))
                    ->action(function (FarmerAllocation $record): void {
                        $record->forceFill(['verification_status' => 'terverifikasi'])->save();
                        Notification::make()->title('Alokasi terverifikasi')->success()->send();
                    }),
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->canAny(['fertilizer.allocation.view', 'fertilizer.report.view']) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListFarmerAllocations::route('/')];
    }
}
