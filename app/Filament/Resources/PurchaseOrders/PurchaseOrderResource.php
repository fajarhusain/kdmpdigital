<?php

namespace App\Filament\Resources\PurchaseOrders;

use App\Filament\Resources\PurchaseOrders\Pages\CreatePurchaseOrder;
use App\Filament\Resources\PurchaseOrders\Pages\ListPurchaseOrders;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\PurchaseOrder;
use App\Modules\Retail\Services\PurchaseService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PurchaseOrderResource extends Resource
{
    protected static ?string $model = PurchaseOrder::class;

    protected static ?string $navigationLabel = 'Pembelian';

    protected static ?string $modelLabel = 'Pembelian';

    protected static ?string $pluralModelLabel = 'Pembelian';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|\UnitEnum|null $navigationGroup = 'Minimarket';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pesanan')->schema([
                Select::make('supplier_id')->label('Pemasok')->relationship('supplier', 'name')->searchable()->required(),
                Select::make('warehouse_id')->label('Gudang tujuan')->relationship('warehouse', 'name')->required(),
                DatePicker::make('expected_at')->label('Perkiraan datang'),
                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ])->columns(2),
            Section::make('Barang')->schema([
                Repeater::make('items')->schema([
                    Select::make('product_id')->label('Produk')->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id'))->searchable()->required(),
                    TextInput::make('quantity')->label('Jumlah')->numeric()->required(),
                    TextInput::make('unit_cost')->label('Harga beli')->numeric()->prefix('Rp')->required(),
                ])->columns(3)->minItems(1)->defaultItems(1),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextEntry::make('number')->label('Nomor'),
                TextEntry::make('supplier.name')->label('Pemasok'),
                TextEntry::make('warehouse.name')->label('Gudang'),
                TextEntry::make('status')->label('Status'),
                TextEntry::make('total')->label('Total')->money('IDR'),
            ])->columns(5),
            RepeatableEntry::make('items')->label('Barang')->schema([
                TextEntry::make('product.name')->label('Produk'),
                TextEntry::make('quantity')->label('Dipesan'),
                TextEntry::make('received_quantity')->label('Diterima'),
                TextEntry::make('unit_cost')->label('Harga')->money('IDR'),
                TextEntry::make('subtotal')->label('Subtotal')->money('IDR'),
            ])->columns(5),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['supplier', 'warehouse']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable(),
                TextColumn::make('supplier.name')->label('Pemasok'),
                TextColumn::make('warehouse.name')->label('Gudang'),
                TextColumn::make('total')->label('Total')->money('IDR'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => str_replace('_', ' ', ucfirst($state))),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    'draft' => 'Draft', 'dipesan' => 'Dipesan', 'diterima_sebagian' => 'Diterima sebagian',
                    'diterima' => 'Diterima', 'dibatalkan' => 'Dibatalkan',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('receive')
                    ->label('Terima Barang')
                    ->icon('heroicon-o-inbox-arrow-down')
                    ->color('success')
                    ->visible(fn (PurchaseOrder $record): bool => in_array($record->status, ['dipesan', 'diterima_sebagian'], true)
                        && (auth()->user()?->can('retail.purchase.manage') ?? false))
                    ->form(fn (PurchaseOrder $record): array => $record->items->map(fn ($item) => TextInput::make('qty_'.$item->id)
                        ->label($item->product->name.' — sisa '.bcsub((string) $item->quantity, (string) $item->received_quantity, 3))
                        ->numeric()->default(0)->minValue(0))->all())
                    ->action(function (PurchaseOrder $record, array $data): void {
                        $items = [];

                        foreach ($record->items as $item) {
                            $quantity = $data['qty_'.$item->id] ?? 0;

                            if ((float) $quantity > 0) {
                                $items[] = ['purchase_order_item_id' => $item->id, 'quantity' => (string) $quantity];
                            }
                        }

                        app(PurchaseService::class)->receive($record, $items, auth()->user());

                        Notification::make()->title('Penerimaan barang dicatat')->success()->send();
                    }),
                Action::make('returnToSupplier')
                    ->label('Retur ke Pemasok')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->visible(fn (PurchaseOrder $record): bool => in_array($record->status, ['diterima', 'diterima_sebagian'], true)
                        && (auth()->user()?->can('retail.purchase.manage') ?? false))
                    ->form(fn (PurchaseOrder $record): array => [
                        ...$record->items->map(fn ($item) => TextInput::make('qty_'.$item->id)
                            ->label($item->product->name.' — harga '.$item->unit_cost)
                            ->numeric()->default(0)->minValue(0))->all(),
                        Textarea::make('reason')->label('Alasan retur')->required(),
                    ])
                    ->action(function (PurchaseOrder $record, array $data): void {
                        $items = [];

                        foreach ($record->items as $item) {
                            $quantity = $data['qty_'.$item->id] ?? 0;

                            if ((float) $quantity > 0) {
                                $items[] = [
                                    'product_id' => $item->product_id,
                                    'quantity' => (string) $quantity,
                                    'unit_cost' => (string) $item->unit_cost,
                                ];
                            }
                        }

                        app(PurchaseService::class)->returnToSupplier($record, $items, $data['reason'], auth()->user());

                        Notification::make()->title('Retur pembelian dicatat')->success()->send();
                    }),
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('retail.purchase.manage') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('retail.purchase.manage') ?? false;
    }

    public static function getPages(): array
    {
        return ['index' => ListPurchaseOrders::route('/'), 'create' => CreatePurchaseOrder::route('/create')];
    }
}
