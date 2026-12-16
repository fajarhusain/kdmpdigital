<?php

namespace App\Filament\Resources\Sales;

use App\Filament\Resources\Sales\Pages\ListSales;
use App\Modules\Retail\Models\Sale;
use App\Modules\Retail\Services\SaleService;
use App\Modules\Retail\Services\SalesReturnService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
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

class SaleResource extends Resource
{
    protected static ?string $model = Sale::class;

    protected static ?string $navigationLabel = 'Penjualan';

    protected static ?string $modelLabel = 'Penjualan';

    protected static ?string $pluralModelLabel = 'Penjualan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|\UnitEnum|null $navigationGroup = 'Minimarket';

    protected static ?int $navigationSort = 6;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextEntry::make('number')->label('Nomor'),
                TextEntry::make('sold_at')->label('Waktu')->dateTime('d M Y H:i'),
                TextEntry::make('cashier.name')->label('Kasir'),
                TextEntry::make('status')->label('Status'),
                TextEntry::make('total')->label('Total')->money('IDR'),
            ])->columns(5),
            RepeatableEntry::make('items')->label('Barang')->schema([
                TextEntry::make('product.name')->label('Produk'),
                TextEntry::make('quantity')->label('Qty'),
                TextEntry::make('unit_price')->label('Harga')->money('IDR'),
                TextEntry::make('subtotal')->label('Subtotal')->money('IDR'),
            ])->columns(4),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['cashier', 'items']))
            ->defaultSort('sold_at', 'desc')
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable(),
                TextColumn::make('sold_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('cashier.name')->label('Kasir'),
                TextColumn::make('items_count')->counts('items')->label('Item'),
                TextColumn::make('total')->label('Total')->money('IDR')->sortable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan',
                        'retur_sebagian' => 'Retur sebagian', default => 'Retur',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'selesai' => 'success', 'dibatalkan' => 'danger', default => 'warning',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan',
                    'retur_sebagian' => 'Retur sebagian', 'retur' => 'Retur',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('receipt')
                    ->label('Struk')
                    ->icon('heroicon-o-printer')
                    ->url(fn (Sale $record): string => route('retail.receipt', $record))
                    ->openUrlInNewTab(),
                Action::make('return')
                    ->label('Retur')
                    ->color('warning')
                    ->visible(fn (Sale $record): bool => in_array($record->status, ['selesai', 'retur_sebagian'], true)
                        && (auth()->user()?->can('retail.return.create') ?? false))
                    ->form(fn (Sale $record): array => [
                        ...$record->items->map(fn ($item) => TextInput::make('qty_'.$item->id)
                            ->label($item->product->name.' — dibeli '.$item->quantity.', sudah retur '.$item->returned_quantity)
                            ->numeric()->default(0)
                            ->minValue(0))->all(),
                        Textarea::make('reason')->label('Alasan retur')->required(),
                    ])
                    ->action(function (Sale $record, array $data): void {
                        $items = [];

                        foreach ($record->items as $item) {
                            $quantity = $data['qty_'.$item->id] ?? 0;

                            if ((float) $quantity > 0) {
                                $items[] = ['sale_item_id' => $item->id, 'quantity' => (string) $quantity];
                            }
                        }

                        app(SalesReturnService::class)->create($record, $items, $data['reason'], auth()->user());

                        Notification::make()->title('Retur tercatat')->success()->send();
                    }),
                Action::make('cancel')
                    ->label('Batalkan')
                    ->color('danger')
                    ->visible(fn (Sale $record): bool => $record->status === 'selesai'
                        && (auth()->user()?->can('retail.sale.cancel') ?? false))
                    ->form([Textarea::make('reason')->label('Alasan pembatalan')->required()])
                    ->action(function (Sale $record, array $data): void {
                        app(SaleService::class)->cancel($record, auth()->user(), $data['reason']);

                        Notification::make()->title('Penjualan dibatalkan')->success()->send();
                    }),
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('retail.sale.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListSales::route('/')];
    }
}
