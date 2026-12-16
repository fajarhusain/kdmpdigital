<?php

namespace App\Filament\Resources\Payments;

use App\Filament\Resources\Payments\Pages\CreatePayment;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\ChartOfAccount;
use App\Modules\Finance\Models\Payment;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static ?string $navigationLabel = 'Pembayaran';

    protected static ?string $modelLabel = 'Pembayaran';

    protected static ?string $pluralModelLabel = 'Pembayaran';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Section::make()->schema([
            DatePicker::make('date')->label('Tanggal')->default(now())->required(),
            Select::make('direction')->label('Arah')->options(['masuk' => 'Masuk', 'keluar' => 'Keluar'])->required(),
            Select::make('cash_account_id')->label('Kas/Bank')->options(fn (): array => CashAccount::query()->pluck('name', 'id')->all())->required(),
            Select::make('counter_account_id')->label('Akun lawan')->options(fn (): array => ChartOfAccount::query()->orderBy('code')->get()->mapWithKeys(fn ($a) => [$a->id => $a->code.' — '.$a->name])->all())->searchable()->required(),
            TextInput::make('amount')->label('Nominal')->numeric()->prefix('Rp')->required(),
            TextInput::make('description')->label('Keterangan')->required()->columnSpanFull(),
            TextInput::make('reference')->label('Referensi'),
        ])->columns(2)]);
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with(['cashAccount', 'counterAccount']))->defaultSort('date', 'desc')->columns([
            TextColumn::make('number')->label('Nomor')->searchable(),
            TextColumn::make('date')->label('Tanggal')->date('d M Y'),
            TextColumn::make('direction')->label('Arah')->badge(),
            TextColumn::make('cashAccount.name')->label('Kas/Bank'),
            TextColumn::make('counterAccount.name')->label('Akun lawan'),
            TextColumn::make('amount')->label('Nominal')->money('IDR'),
        ])->filters([SelectFilter::make('direction')->label('Arah')->options(['masuk' => 'Masuk', 'keluar' => 'Keluar'])]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->canAny(['finance.payment.create', 'finance.report.view']) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('finance.payment.create') ?? false;
    }

    public static function getPages(): array
    {
        return ['index' => ListPayments::route('/'), 'create' => CreatePayment::route('/create')];
    }
}
