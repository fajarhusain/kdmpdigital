<?php

namespace App\Filament\Resources\Expenses;

use App\Filament\Resources\Expenses\Pages\CreateExpense;
use App\Filament\Resources\Expenses\Pages\ListExpenses;
use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\ChartOfAccount;
use App\Modules\Finance\Models\Expense;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static ?string $navigationLabel = 'Pengeluaran';

    protected static ?string $modelLabel = 'Pengeluaran';

    protected static ?string $pluralModelLabel = 'Pengeluaran';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingDown;

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Section::make()->schema([
            DatePicker::make('date')->label('Tanggal')->default(now())->required(),
            Select::make('expense_account_id')->label('Akun beban')
                ->options(fn (): array => ChartOfAccount::query()->where('type', 'beban')->orderBy('code')->pluck('name', 'id')->all())
                ->searchable()->required(),
            Select::make('cash_account_id')->label('Kas/Bank')
                ->options(fn (): array => CashAccount::query()->pluck('name', 'id')->all())->required(),
            TextInput::make('amount')->label('Nominal')->numeric()->prefix('Rp')->required(),
            TextInput::make('description')->label('Keterangan')->required()->columnSpanFull(),
            TextInput::make('reference')->label('Referensi'),
        ])->columns(2)]);
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with(['expenseAccount', 'cashAccount']))->defaultSort('date', 'desc')->columns([
            TextColumn::make('number')->label('Nomor')->searchable(),
            TextColumn::make('date')->label('Tanggal')->date('d M Y'),
            TextColumn::make('expenseAccount.name')->label('Akun'),
            TextColumn::make('cashAccount.name')->label('Kas/Bank'),
            TextColumn::make('amount')->label('Nominal')->money('IDR'),
            TextColumn::make('description')->label('Keterangan')->limit(40),
        ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->canAny(['finance.expense.create', 'finance.report.view']) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('finance.expense.create') ?? false;
    }

    public static function getPages(): array
    {
        return ['index' => ListExpenses::route('/'), 'create' => CreateExpense::route('/create')];
    }
}
