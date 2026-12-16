<?php

namespace App\Filament\Resources\StockMovements;

use App\Filament\Resources\StockMovements\Pages\ListStockMovements;
use App\Modules\Retail\Models\StockMovement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;

    protected static ?string $navigationLabel = 'Kartu Stok';

    protected static ?string $modelLabel = 'Pergerakan Stok';

    protected static ?string $pluralModelLabel = 'Kartu Stok';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsUpDown;

    protected static string|\UnitEnum|null $navigationGroup = 'Minimarket';

    protected static ?int $navigationSort = 9;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['warehouse', 'product']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('warehouse.name')->label('Gudang'),
                TextColumn::make('product.name')->label('Produk')->searchable(),
                TextColumn::make('type')->label('Jenis')->badge(),
                TextColumn::make('quantity')->label('Jumlah')->numeric(decimalPlaces: 3),
                TextColumn::make('balance_after')->label('Saldo')->numeric(decimalPlaces: 3),
                TextColumn::make('reference_type')->label('Referensi')->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('warehouse_id')->label('Gudang')->relationship('warehouse', 'name'),
                SelectFilter::make('product_id')->label('Produk')->relationship('product', 'name')->searchable(),
                SelectFilter::make('type')->label('Jenis')->options([
                    'masuk' => 'Masuk', 'keluar' => 'Keluar', 'transfer_masuk' => 'Transfer masuk',
                    'transfer_keluar' => 'Transfer keluar', 'opname' => 'Opname',
                ]),
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->canAny(['retail.stock.manage', 'retail.report.view']) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListStockMovements::route('/')];
    }
}
