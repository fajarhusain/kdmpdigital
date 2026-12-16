<?php

namespace App\Filament\Resources\AuditLogs\Tables;

use App\Modules\Core\Models\AuditLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i:s')->sortable(),
                TextColumn::make('event')->label('Peristiwa')->badge()->searchable(),
                TextColumn::make('user.name')->label('Pengguna')->placeholder('sistem'),
                TextColumn::make('auditable_type')->label('Objek')
                    ->formatStateUsing(fn (?string $state): string => $state ? Str::afterLast($state, '\\') : '-')
                    ->placeholder('-'),
                TextColumn::make('auditable_id')->label('ID')->placeholder('-'),
                TextColumn::make('description')->label('Keterangan')->placeholder('-')->wrap(),
                TextColumn::make('ip_address')->label('IP')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('event')
                    ->label('Peristiwa')
                    ->options(fn (): array => AuditLog::query()
                        ->distinct()->orderBy('event')->pluck('event', 'event')->all()),
            ]);
    }
}
