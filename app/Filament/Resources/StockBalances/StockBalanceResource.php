<?php

namespace App\Filament\Resources\StockBalances;

use App\Filament\Resources\StockBalances\Pages\ListStockBalances;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\StockBalance;
use App\Modules\Retail\Models\Warehouse;
use App\Modules\Retail\Services\InventoryService;
use App\Modules\Retail\Services\StockOpnameService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StockBalanceResource extends Resource
{
    protected static ?string $model = StockBalance::class;

    protected static ?string $navigationLabel = 'Persediaan';

    protected static ?string $modelLabel = 'Saldo Stok';

    protected static ?string $pluralModelLabel = 'Persediaan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|\UnitEnum|null $navigationGroup = 'Minimarket';

    protected static ?int $navigationSort = 5;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['product', 'warehouse']))
            ->columns([
                TextColumn::make('warehouse.name')->label('Gudang')->sortable(),
                TextColumn::make('product.sku')->label('SKU')->searchable(),
                TextColumn::make('product.name')->label('Produk')->searchable(),
                TextColumn::make('quantity')->label('Stok')->numeric(decimalPlaces: 3)->badge()
                    ->color(fn (StockBalance $record): string => bccomp((string) $record->quantity, (string) $record->product->minimum_stock, 3) <= 0 ? 'danger' : 'success'),
                TextColumn::make('product.minimum_stock')->label('Minimum')->numeric(decimalPlaces: 3),
                TextColumn::make('average_cost')->label('Harga rata-rata')->money('IDR'),
                TextColumn::make('updated_at')->label('Diperbarui')->dateTime('d M Y H:i'),
            ])
            ->filters([
                SelectFilter::make('warehouse_id')->label('Gudang')->relationship('warehouse', 'name'),
            ])
            ->headerActions([
                Action::make('transfer')
                    ->label('Transfer Stok')
                    ->icon('heroicon-o-arrows-right-left')
                    ->form([
                        Select::make('from_warehouse_id')->label('Dari gudang')->options(fn () => Warehouse::query()->pluck('name', 'id'))->required(),
                        Select::make('to_warehouse_id')->label('Ke gudang')->options(fn () => Warehouse::query()->pluck('name', 'id'))->required(),
                        Select::make('product_id')->label('Produk')->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id'))->searchable()->required(),
                        TextInput::make('quantity')->label('Jumlah')->numeric()->required(),
                    ])
                    ->action(function (array $data): void {
                        app(InventoryService::class)->transfer(
                            (int) $data['from_warehouse_id'],
                            (int) $data['to_warehouse_id'],
                            (int) $data['product_id'],
                            (string) $data['quantity'],
                            auth()->id(),
                        );

                        Notification::make()->title('Transfer stok berhasil')->success()->send();
                    }),
            ])
            ->recordActions([
                Action::make('adjust')
                    ->label('Opname')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->visible(fn (): bool => auth()->user()?->can('retail.stock.manage') ?? false)
                    ->form([
                        TextInput::make('counted_quantity')->label('Jumlah fisik')->numeric()->required(),
                    ])
                    ->action(function (StockBalance $record, array $data): void {
                        $opname = app(StockOpnameService::class)->create(
                            $record->warehouse_id,
                            [['product_id' => $record->product_id, 'counted_quantity' => $data['counted_quantity']]],
                            auth()->user(),
                        );

                        app(StockOpnameService::class)->finalize($opname, auth()->user());

                        Notification::make()->title('Stok disesuaikan')->success()->send();
                    }),
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('retail.stock.manage') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListStockBalances::route('/')];
    }
}
