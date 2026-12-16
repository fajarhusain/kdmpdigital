<?php

namespace App\Filament\Resources\Fertilizers;

use App\Filament\Resources\Fertilizers\Pages\CreateFertilizer;
use App\Filament\Resources\Fertilizers\Pages\EditFertilizer;
use App\Filament\Resources\Fertilizers\Pages\ListFertilizers;
use App\Modules\Fertilizer\Models\Fertilizer;
use App\Modules\Fertilizer\Services\FertilizerStockService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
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

class FertilizerResource extends Resource
{
    protected static ?string $model = Fertilizer::class;

    protected static ?string $navigationLabel = 'Produk & Stok Pupuk';

    protected static ?string $modelLabel = 'Pupuk';

    protected static ?string $pluralModelLabel = 'Produk & Stok Pupuk';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|\UnitEnum|null $navigationGroup = 'Pupuk';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Section::make()->schema([
            TextInput::make('name')->label('Jenis pupuk')->required()->maxLength(100)->unique(ignoreRecord: true),
            TextInput::make('unit')->label('Satuan')->default('kg')->required()->maxLength(20),
            TextInput::make('price')->label('Harga')->numeric()->prefix('Rp')->required(),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ])->columns(2)]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Pupuk')->searchable(),
            TextColumn::make('unit')->label('Satuan'),
            TextColumn::make('price')->label('Harga')->money('IDR'),
            TextColumn::make('stock')->label('Stok')->state(fn (Fertilizer $record): string => $record->stock())->numeric(decimalPlaces: 3)->badge(),
            IconColumn::make('is_active')->label('Aktif')->boolean(),
        ])->recordActions([
            Action::make('receive')
                ->label('Penerimaan')->color('success')
                ->visible(fn (): bool => auth()->user()?->can('fertilizer.stock.manage') ?? false)
                ->form([
                    TextInput::make('quantity')->label('Jumlah masuk')->numeric()->required(),
                    TextInput::make('notes')->label('Catatan'),
                ])
                ->action(function (Fertilizer $record, array $data): void {
                    $balance = app(FertilizerStockService::class)->receive($record, (string) $data['quantity'], auth()->user(), $data['notes'] ?? null);
                    Notification::make()->title('Stok pupuk diterima')->body('Saldo: '.$balance.' '.$record->unit)->success()->send();
                }),
            EditAction::make(),
        ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->canAny(['fertilizer.stock.manage', 'fertilizer.report.view']) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('fertilizer.stock.manage') ?? false;
    }

    public static function getPages(): array
    {
        return ['index' => ListFertilizers::route('/'), 'create' => CreateFertilizer::route('/create'), 'edit' => EditFertilizer::route('/{record}/edit')];
    }
}
