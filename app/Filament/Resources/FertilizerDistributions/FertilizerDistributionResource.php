<?php

namespace App\Filament\Resources\FertilizerDistributions;

use App\Filament\Resources\FertilizerDistributions\Pages\ListFertilizerDistributions;
use App\Modules\Fertilizer\Models\FarmerAllocation;
use App\Modules\Fertilizer\Models\FertilizerDistribution;
use App\Modules\Fertilizer\Services\RedemptionService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class FertilizerDistributionResource extends Resource
{
    protected static ?string $model = FertilizerDistribution::class;

    protected static ?string $navigationLabel = 'Penebusan Pupuk';

    protected static ?string $modelLabel = 'Penebusan';

    protected static ?string $pluralModelLabel = 'Penebusan Pupuk';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|\UnitEnum|null $navigationGroup = 'Pupuk';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['farmer.person', 'items.fertilizer', 'distributor']))
            ->defaultSort('distributed_at', 'desc')
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable(),
                TextColumn::make('farmer.person.name')->label('Petani'),
                TextColumn::make('items_count')->counts('items')->label('Item'),
                TextColumn::make('total')->label('Total')->money('IDR'),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn (string $state): string => $state === 'selesai' ? 'success' : 'danger'),
                TextColumn::make('distributed_at')->label('Waktu')->dateTime('d M Y H:i'),
            ])
            ->filters([SelectFilter::make('status')->label('Status')->options(['selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'])])
            ->headerActions([
                Action::make('redeem')
                    ->label('Penebusan Baru')
                    ->icon('heroicon-o-plus-circle')
                    ->visible(fn (): bool => auth()->user()?->can('fertilizer.redemption.create') ?? false)
                    ->form([
                        Select::make('farmer_allocation_id')
                            ->label('Alokasi terverifikasi')
                            ->options(fn (): array => FarmerAllocation::query()
                                ->with(['farmer.person', 'fertilizer'])
                                ->where('verification_status', 'terverifikasi')
                                ->whereColumn('redeemed_quantity', '<', 'allocated_quantity')
                                ->get()
                                ->mapWithKeys(fn (FarmerAllocation $allocation) => [
                                    $allocation->id => ($allocation->farmer?->person?->name ?? '-')
                                        .' — '.$allocation->fertilizer?->name
                                        .' (sisa '.$allocation->remaining().' '.$allocation->fertilizer?->unit.')',
                                ])->all())
                            ->searchable()
                            ->required(),
                        TextInput::make('quantity')->label('Jumlah ditebus')->numeric()->required(),
                        Textarea::make('notes')->label('Catatan'),
                    ])
                    ->action(function (array $data): void {
                        $allocation = FarmerAllocation::query()->findOrFail($data['farmer_allocation_id']);

                        app(RedemptionService::class)->redeem(
                            $allocation->farmer,
                            [['allocation_id' => $allocation->id, 'quantity' => (string) $data['quantity']]],
                            (string) Str::uuid(),
                            auth()->user(),
                            $data['notes'] ?? null,
                        );

                        Notification::make()->title('Penebusan pupuk tercatat')->success()->send();
                    }),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label('Batalkan')->color('danger')
                    ->visible(fn (FertilizerDistribution $record): bool => $record->status === 'selesai'
                        && (auth()->user()?->can('fertilizer.redemption.create') ?? false))
                    ->form([Textarea::make('reason')->label('Alasan pembatalan')->required()])
                    ->action(function (FertilizerDistribution $record, array $data): void {
                        app(RedemptionService::class)->cancel($record, auth()->user(), $data['reason']);
                        Notification::make()->title('Penebusan dibatalkan')->success()->send();
                    }),
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->canAny(['fertilizer.redemption.create', 'fertilizer.report.view']) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListFertilizerDistributions::route('/')];
    }
}
