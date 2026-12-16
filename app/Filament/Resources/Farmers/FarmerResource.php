<?php

namespace App\Filament\Resources\Farmers;

use App\Filament\Resources\Farmers\Pages\CreateFarmer;
use App\Filament\Resources\Farmers\Pages\ListFarmers;
use App\Modules\Fertilizer\Models\Farmer;
use App\Modules\Fertilizer\Services\FarmerService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FarmerResource extends Resource
{
    protected static ?string $model = Farmer::class;

    protected static ?string $navigationLabel = 'Data Petani';

    protected static ?string $modelLabel = 'Petani';

    protected static ?string $pluralModelLabel = 'Data Petani';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|\UnitEnum|null $navigationGroup = 'Pupuk';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Section::make('Data petani')->schema([
            TextInput::make('nik')->label('NIK')->length(16)->numeric()->required(),
            TextInput::make('name')->label('Nama petani')->required()->maxLength(150),
            Select::make('farmer_group_id')->label('Kelompok tani')->relationship('group', 'name')->searchable()->preload(),
            TextInput::make('phone')->label('Telepon')->tel()->maxLength(20),
            TextInput::make('registration_number')->label('No. registrasi petani')->maxLength(50),
            TextInput::make('erdkk_reference')->label('Referensi e-RDKK')->maxLength(100),
            Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
        ])->columns(2)]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['person', 'group']))
            ->columns([
                TextColumn::make('person.name')->label('Nama')->searchable(),
                TextColumn::make('person.nik_masked')->label('NIK')->state(fn (Farmer $record): string => $record->person?->maskedNik() ?? ''),
                TextColumn::make('group.name')->label('Kelompok')->placeholder('-'),
                TextColumn::make('erdkk_reference')->label('e-RDKK')->placeholder('-'),
                TextColumn::make('verification_status')->label('Verifikasi')->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'terverifikasi' => 'success', 'ditolak' => 'danger', default => 'warning',
                    }),
            ])
            ->filters([SelectFilter::make('verification_status')->label('Status')
                ->options(['menunggu' => 'Menunggu', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak'])])
            ->recordActions([
                Action::make('verify')
                    ->label('Verifikasi')->color('success')->requiresConfirmation()
                    ->visible(fn (): bool => auth()->user()?->can('fertilizer.farmer.manage') ?? false)
                    ->action(function (Farmer $record): void {
                        app(FarmerService::class)->verify($record, auth()->user());
                        Notification::make()->title('Petani terverifikasi')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Tolak')->color('danger')
                    ->visible(fn (): bool => auth()->user()?->can('fertilizer.farmer.manage') ?? false)
                    ->form([Textarea::make('reason')->label('Alasan')->required()])
                    ->action(function (Farmer $record, array $data): void {
                        app(FarmerService::class)->reject($record, auth()->user(), $data['reason']);
                        Notification::make()->title('Petani ditolak')->success()->send();
                    }),
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->canAny(['fertilizer.farmer.view', 'fertilizer.farmer.manage']) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('fertilizer.farmer.manage') ?? false;
    }

    public static function getPages(): array
    {
        return ['index' => ListFarmers::route('/'), 'create' => CreateFarmer::route('/create')];
    }
}
