<?php

namespace App\Filament\Resources\LpgQuotaPolicies;

use App\Filament\Resources\LpgQuotaPolicies\Pages\CreateLpgQuotaPolicy;
use App\Filament\Resources\LpgQuotaPolicies\Pages\ListLpgQuotaPolicies;
use App\Modules\LPG\Models\LpgQuotaPolicy;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class LpgQuotaPolicyResource extends Resource
{
    protected static ?string $model = LpgQuotaPolicy::class;

    protected static ?string $navigationLabel = 'Kebijakan Kuota LPG';

    protected static ?string $modelLabel = 'Kebijakan Kuota';

    protected static ?string $pluralModelLabel = 'Kebijakan Kuota LPG';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|\UnitEnum|null $navigationGroup = 'LPG';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Kebijakan Operasional Koperasi')
                ->description('Ini kebijakan operasional koperasi, bukan ketentuan pemerintah. Hanya satu kebijakan aktif pada satu waktu.')
                ->schema([
                    TextInput::make('name')->label('Nama kebijakan')->required()->maxLength(100),
                    TextInput::make('max_cylinders')->label('Maksimal tabung per KK')->numeric()->default(1)->required(),
                    TextInput::make('period_days')->label('Periode (hari)')->numeric()->default(7)->required(),
                    DatePicker::make('starts_at')->label('Mulai berlaku')->required()->default(now()),
                    DatePicker::make('ends_at')->label('Berakhir (kosongkan bila tanpa batas)'),
                    Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nama'),
                TextColumn::make('max_cylinders')->label('Maks tabung'),
                TextColumn::make('period_days')->label('Periode (hari)'),
                TextColumn::make('starts_at')->label('Mulai')->date('d M Y'),
                TextColumn::make('ends_at')->label('Berakhir')->date('d M Y')->placeholder('Tanpa batas'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('lpg.quota.manage') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('lpg.quota.manage') ?? false;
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
        return ['index' => ListLpgQuotaPolicies::route('/'), 'create' => CreateLpgQuotaPolicy::route('/create')];
    }
}
