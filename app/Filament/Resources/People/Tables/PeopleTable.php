<?php

namespace App\Filament\Resources\People\Tables;

use App\Modules\Core\Services\PersonService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PeopleTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('nik_masked')->label('NIK')->state(fn ($record): string => $record->maskedNik()),
                TextColumn::make('phone')->label('Telepon')->placeholder('-'),
                TextColumn::make('village')->label('Desa')->placeholder('-'),
                TextColumn::make('verification_status')->label('Verifikasi')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'verified' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'verified' => 'Terverifikasi',
                        'rejected' => 'Ditolak',
                        default => 'Menunggu',
                    }),
                TextColumn::make('verified_at')->label('Diverifikasi')->dateTime('d M Y H:i')->placeholder('-'),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('verification_status')->label('Status verifikasi')
                    ->options(['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak']),
            ])
            ->recordActions([
                Action::make('viewNik')
                    ->label('Lihat NIK')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->visible(fn (): bool => auth()->user()?->can('people.nik.view') ?? false)
                    ->url(fn ($record): string => route('people.nik', $record))
                    ->openUrlInNewTab(),
                Action::make('verify')
                    ->label('Verifikasi')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn ($record): bool => auth()->user()?->can('people.verify') && $record->verification_status !== 'verified')
                    ->action(fn ($record) => app(PersonService::class)->verify($record, auth()->user())),
                Action::make('reject')
                    ->label('Tolak')
                    ->color('danger')
                    ->visible(fn ($record): bool => auth()->user()?->can('people.verify'))
                    ->form([
                        Textarea::make('reason')->label('Alasan penolakan')->required(),
                    ])
                    ->action(fn ($record, array $data) => app(PersonService::class)->reject($record, auth()->user(), $data['reason'])),
                EditAction::make(),
            ]);
    }
}
