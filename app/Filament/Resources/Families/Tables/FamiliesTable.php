<?php

namespace App\Filament\Resources\Families\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FamiliesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kk_masked')->label('No. KK')->state(fn ($record): string => $record->maskedKk()),
                TextColumn::make('head.name')->label('Kepala keluarga')->placeholder('-'),
                TextColumn::make('village')->label('Desa')->placeholder('-'),
                TextColumn::make('members_count')->counts('memberships')->label('Anggota'),
                TextColumn::make('verification_status')->label('Verifikasi')->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'verified' => 'Terverifikasi',
                        'rejected' => 'Ditolak',
                        default => 'Menunggu',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'verified' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('verification_status')->label('Status verifikasi')
                    ->options(['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak']),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
