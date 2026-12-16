<?php

namespace App\Filament\Resources\LpgProducts;

use App\Filament\Resources\LpgProducts\Pages\CreateLpgProduct;
use App\Filament\Resources\LpgProducts\Pages\EditLpgProduct;
use App\Filament\Resources\LpgProducts\Pages\ListLpgProducts;
use App\Modules\LPG\Models\LpgProduct;
use App\Modules\LPG\Services\LpgStockService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LpgProductResource extends Resource
{
    protected static ?string $model = LpgProduct::class;

    protected static ?string $navigationLabel = 'Produk & Stok LPG';

    protected static ?string $modelLabel = 'Produk LPG';

    protected static ?string $pluralModelLabel = 'Produk & Stok LPG';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    protected static string|\UnitEnum|null $navigationGroup = 'LPG';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Section::make()->schema([
            TextInput::make('name')->label('Nama produk')->required()->maxLength(100),
            TextInput::make('size_kg')->label('Ukuran (kg)')->numeric()->default(3)->required(),
            TextInput::make('price')->label('Harga jual')->numeric()->prefix('Rp')->required(),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ])->columns(2)]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Produk')->searchable(),
                TextColumn::make('size_kg')->label('Ukuran (kg)'),
                TextColumn::make('price')->label('Harga')->money('IDR'),
                TextColumn::make('stock')->label('Stok tabung')->state(fn (LpgProduct $record): int => $record->stock())->badge(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                Action::make('receive')
                    ->label('Penerimaan')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(fn (): bool => auth()->user()?->can('lpg.stock.manage') ?? false)
                    ->form([
                        TextInput::make('quantity')->label('Jumlah tabung masuk')->numeric()->required()->minValue(1),
                        TextInput::make('notes')->label('Catatan'),
                    ])
                    ->action(function (LpgProduct $record, array $data): void {
                        $balance = app(LpgStockService::class)->receive($record, (int) $data['quantity'], auth()->user(), $data['notes'] ?? null);
                        Notification::make()->title('Stok LPG diterima')->body('Saldo: '.$balance.' tabung')->success()->send();
                    }),
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('lpg.stock.manage') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('lpg.stock.manage') ?? false;
    }

    public static function getPages(): array
    {
        return ['index' => ListLpgProducts::route('/'), 'create' => CreateLpgProduct::route('/create'), 'edit' => EditLpgProduct::route('/{record}/edit')];
    }
}
