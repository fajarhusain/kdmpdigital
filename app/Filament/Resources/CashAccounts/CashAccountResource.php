<?php

namespace App\Filament\Resources\CashAccounts;

use App\Filament\Resources\CashAccounts\Pages\CreateCashAccount;
use App\Filament\Resources\CashAccounts\Pages\ListCashAccounts;
use App\Modules\Finance\Models\CashAccount;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CashAccountResource extends Resource
{
    protected static ?string $model = CashAccount::class;

    protected static ?string $navigationLabel = 'Kas & Bank';

    protected static ?string $modelLabel = 'Kas/Bank';

    protected static ?string $pluralModelLabel = 'Kas & Bank';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Section::make()->schema([
            TextInput::make('code')->label('Kode')->required()->maxLength(20)->unique(ignoreRecord: true),
            TextInput::make('name')->label('Nama')->required()->maxLength(100),
            Select::make('type')->label('Tipe')->options(['kas' => 'Kas', 'bank' => 'Bank'])->required(),
            Select::make('account_id')->label('Akun bagan akun')->relationship('account', 'name')->searchable()->preload()->required(),
            TextInput::make('opening_balance')->label('Saldo awal')->numeric()->default(0),
        ])->columns(2)]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->label('Kode')->searchable(),
            TextColumn::make('name')->label('Nama'),
            TextColumn::make('type')->label('Tipe')->badge(),
            TextColumn::make('account.code')->label('Akun'),
            TextColumn::make('opening_balance')->label('Saldo awal')->money('IDR'),
        ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->canAny(['finance.account.manage', 'finance.report.view']) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('finance.account.manage') ?? false;
    }

    public static function getPages(): array
    {
        return ['index' => ListCashAccounts::route('/'), 'create' => CreateCashAccount::route('/create')];
    }
}
