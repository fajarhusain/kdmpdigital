<?php

namespace App\Filament\Resources\JournalEntries;

use App\Filament\Resources\JournalEntries\Pages\ListJournalEntries;
use App\Modules\Finance\Models\JournalEntry;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class JournalEntryResource extends Resource
{
    protected static ?string $model = JournalEntry::class;

    protected static ?string $navigationLabel = 'Jurnal Umum';

    protected static ?string $modelLabel = 'Jurnal';

    protected static ?string $pluralModelLabel = 'Jurnal Umum';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 3;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextEntry::make('number')->label('Nomor'),
                TextEntry::make('date')->label('Tanggal')->date('d M Y'),
                TextEntry::make('description')->label('Keterangan'),
                TextEntry::make('status')->label('Status'),
                TextEntry::make('total_debit')->label('Total debit')->money('IDR'),
                TextEntry::make('total_credit')->label('Total kredit')->money('IDR'),
            ])->columns(3),
            RepeatableEntry::make('lines')->label('Baris')->schema([
                TextEntry::make('account.code')->label('Akun'),
                TextEntry::make('account.name')->label('Nama akun'),
                TextEntry::make('debit')->label('Debit')->money('IDR'),
                TextEntry::make('credit')->label('Kredit')->money('IDR'),
            ])->columns(4),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('date', 'desc')->defaultSort('id', 'desc')->columns([
            TextColumn::make('number')->label('Nomor')->searchable(),
            TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
            TextColumn::make('description')->label('Keterangan')->limit(50),
            TextColumn::make('source_type')->label('Sumber'),
            TextColumn::make('total_debit')->label('Debit')->money('IDR'),
            TextColumn::make('status')->label('Status')->badge(),
        ])->filters([
            SelectFilter::make('status')->label('Status')->options(['posted' => 'Posted', 'reversed' => 'Reversed']),
            SelectFilter::make('source_type')->label('Sumber')->options(fn (): array => JournalEntry::query()->distinct()->pluck('source_type', 'source_type')->all()),
        ])->recordActions([ViewAction::make()]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->canAny(['finance.journal.view', 'finance.report.view']) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListJournalEntries::route('/')];
    }
}
