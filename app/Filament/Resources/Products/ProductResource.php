<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Modules\Retail\Models\Product;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationLabel = 'Produk';

    protected static ?string $modelLabel = 'Produk';

    protected static ?string $pluralModelLabel = 'Produk';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static string|\UnitEnum|null $navigationGroup = 'Minimarket';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Section::make()->schema([
            TextInput::make('sku')->label('SKU')->required()->maxLength(50)->unique(ignoreRecord: true),
            TextInput::make('barcode')->label('Barcode')->maxLength(50)->unique(ignoreRecord: true),
            TextInput::make('name')->label('Nama produk')->required()->maxLength(150),
            Select::make('category_id')->label('Kategori')->relationship('category', 'name')->searchable()->preload(),
            Select::make('unit_id')->label('Satuan')->relationship('unit', 'name')->required()->searchable()->preload(),
            TextInput::make('cost_price')->label('Harga beli')->numeric()->prefix('Rp')->required(),
            TextInput::make('sell_price')->label('Harga jual')->numeric()->prefix('Rp')->required(),
            TextInput::make('minimum_stock')->label('Stok minimum')->numeric()->default(0),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ])->columns(2)]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withSum('balances as total_stock', 'quantity'))
            ->columns([
                TextColumn::make('sku')->label('SKU')->searchable(),
                TextColumn::make('barcode')->label('Barcode')->searchable()->toggleable(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('category.name')->label('Kategori')->placeholder('-'),
                TextColumn::make('sell_price')->label('Harga jual')->money('IDR')->sortable(),
                TextColumn::make('total_stock')->label('Stok')->numeric(decimalPlaces: 3)->badge()
                    ->color(fn ($record): string => bccomp((string) ($record->total_stock ?? '0'), (string) $record->minimum_stock, 3) <= 0 ? 'danger' : 'success'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('category_id')->label('Kategori')->relationship('category', 'name'),
                SelectFilter::make('is_active')->label('Status')->options([1 => 'Aktif', 0 => 'Nonaktif']),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('retail.product.manage') ?? false;
    }

    public static function getPages(): array
    {
        return ['index' => ListProducts::route('/'), 'create' => CreateProduct::route('/create'), 'edit' => EditProduct::route('/{record}/edit')];
    }
}
