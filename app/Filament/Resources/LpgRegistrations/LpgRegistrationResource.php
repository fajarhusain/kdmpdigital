<?php

namespace App\Filament\Resources\LpgRegistrations;

use App\Filament\Resources\LpgRegistrations\Pages\CreateLpgRegistration;
use App\Filament\Resources\LpgRegistrations\Pages\ListLpgRegistrations;
use App\Modules\LPG\Models\LpgRegistration;
use App\Modules\LPG\Services\RegistrationService;
use BackedEnum;
use Filament\Actions\Action;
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

class LpgRegistrationResource extends Resource
{
    protected static ?string $model = LpgRegistration::class;

    protected static ?string $navigationLabel = 'Registrasi LPG';

    protected static ?string $modelLabel = 'Registrasi LPG';

    protected static ?string $pluralModelLabel = 'Registrasi LPG';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    protected static string|\UnitEnum|null $navigationGroup = 'LPG';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data pemohon')
                ->description('NIK dan KK disimpan terenkripsi; tampilan hanya tersamar.')
                ->schema([
                    TextInput::make('nik')->label('NIK')->length(16)->numeric()->required(),
                    TextInput::make('kk_number')->label('Nomor KK')->length(16)->numeric()->required(),
                    TextInput::make('name')->label('Nama pemohon')->required()->maxLength(150),
                    TextInput::make('phone')->label('Telepon')->tel()->maxLength(20),
                    Textarea::make('address')->label('Alamat')->rows(2)->columnSpanFull(),
                    TextInput::make('village')->label('Desa'),
                    TextInput::make('district')->label('Kecamatan'),
                    Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['person', 'family']))
            ->defaultSort('submitted_at', 'desc')
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable(),
                TextColumn::make('person.name')->label('Pemohon')->searchable(),
                TextColumn::make('person.nik_masked')->label('NIK')->state(fn (LpgRegistration $record): string => $record->person?->maskedNik() ?? ''),
                TextColumn::make('family.kk_masked')->label('No. KK')->state(fn (LpgRegistration $record): string => $record->family?->maskedKk() ?? ''),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => str_replace('_', ' ', ucfirst($state)))
                    ->color(fn (string $state): string => match ($state) {
                        'terverifikasi' => 'success', 'ditolak' => 'danger', default => 'warning',
                    }),
                TextColumn::make('submitted_at')->label('Diajukan')->dateTime('d M Y H:i'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    'menunggu_verifikasi' => 'Menunggu verifikasi',
                    'terverifikasi' => 'Terverifikasi',
                    'ditolak' => 'Ditolak',
                ]),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label('Verifikasi')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (LpgRegistration $record): bool => $record->status !== 'terverifikasi'
                        && (auth()->user()?->can('lpg.registration.verify') ?? false))
                    ->action(function (LpgRegistration $record): void {
                        app(RegistrationService::class)->verify($record, auth()->user());
                        Notification::make()->title('Registrasi terverifikasi')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->color('danger')
                    ->visible(fn (): bool => auth()->user()?->can('lpg.registration.verify') ?? false)
                    ->form([Textarea::make('reason')->label('Alasan penolakan')->required()])
                    ->action(function (LpgRegistration $record, array $data): void {
                        app(RegistrationService::class)->reject($record, auth()->user(), $data['reason']);
                        Notification::make()->title('Registrasi ditolak')->success()->send();
                    }),
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('lpg.registration.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('lpg.registration.create') ?? false;
    }

    public static function getPages(): array
    {
        return ['index' => ListLpgRegistrations::route('/'), 'create' => CreateLpgRegistration::route('/create')];
    }
}
