<?php

namespace App\Filament\Resources\LpgDistributions;

use App\Filament\Resources\LpgDistributions\Pages\ListLpgDistributions;
use App\Modules\LPG\Models\LpgDistribution;
use App\Modules\LPG\Models\LpgProduct;
use App\Modules\LPG\Models\LpgRegistration;
use App\Modules\LPG\Services\DistributionService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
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

class LpgDistributionResource extends Resource
{
    protected static ?string $model = LpgDistribution::class;

    protected static ?string $navigationLabel = 'Distribusi LPG';

    protected static ?string $modelLabel = 'Distribusi LPG';

    protected static ?string $pluralModelLabel = 'Distribusi LPG';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|\UnitEnum|null $navigationGroup = 'LPG';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['registration.person', 'registration.family', 'product', 'distributor']))
            ->defaultSort('distributed_at', 'desc')
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable(),
                TextColumn::make('registration.person.name')->label('Penerima'),
                TextColumn::make('registration.family.kk_masked')->label('No. KK')
                    ->state(fn (LpgDistribution $record): string => $record->registration?->family?->maskedKk() ?? ''),
                TextColumn::make('product.name')->label('Produk'),
                TextColumn::make('quantity')->label('Tabung'),
                TextColumn::make('total')->label('Total')->money('IDR'),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn (string $state): string => $state === 'selesai' ? 'success' : 'danger'),
                TextColumn::make('distributed_at')->label('Waktu')->dateTime('d M Y H:i'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(['selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan']),
            ])
            ->headerActions([
                Action::make('distribute')
                    ->label('Distribusi Baru')
                    ->icon('heroicon-o-plus-circle')
                    ->visible(fn (): bool => auth()->user()?->can('lpg.distribution.create') ?? false)
                    ->form([
                        Select::make('registration_id')
                            ->label('Registrasi terverifikasi')
                            ->options(fn (): array => LpgRegistration::query()
                                ->where('status', 'terverifikasi')
                                ->with('person')
                                ->get()
                                ->mapWithKeys(fn (LpgRegistration $registration) => [
                                    $registration->id => $registration->number.' — '.($registration->person?->name ?? '-'),
                                ])->all())
                            ->searchable()
                            ->required(),
                        Select::make('lpg_product_id')
                            ->label('Produk')
                            ->options(fn (): array => LpgProduct::query()->where('is_active', true)->pluck('name', 'id')->all())
                            ->required(),
                        TextInput::make('quantity')->label('Jumlah tabung')->numeric()->default(1)->required()->minValue(1),
                        Textarea::make('notes')->label('Catatan'),
                        FileUpload::make('proof_path')
                            ->label('Bukti transaksi (opsional, disimpan privat)')
                            ->disk('local')
                            ->directory('lpg-proofs')
                            ->visibility('private'),
                    ])
                    ->action(function (array $data): void {
                        app(DistributionService::class)->distribute(
                            LpgRegistration::query()->findOrFail($data['registration_id']),
                            LpgProduct::query()->findOrFail($data['lpg_product_id']),
                            (int) $data['quantity'],
                            (string) Str::uuid(),
                            auth()->user(),
                            $data['notes'] ?? null,
                            $data['proof_path'] ?? null,
                        );

                        Notification::make()->title('Distribusi LPG tercatat')->success()->send();
                    }),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label('Batalkan')
                    ->color('danger')
                    ->visible(fn (LpgDistribution $record): bool => $record->status === 'selesai'
                        && (auth()->user()?->can('lpg.distribution.cancel') ?? false))
                    ->form([Textarea::make('reason')->label('Alasan pembatalan')->required()])
                    ->action(function (LpgDistribution $record, array $data): void {
                        app(DistributionService::class)->cancel($record, auth()->user(), $data['reason']);
                        Notification::make()->title('Distribusi dibatalkan')->success()->send();
                    }),
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->canAny(['lpg.distribution.create', 'lpg.report.view']) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListLpgDistributions::route('/')];
    }
}
