<?php

namespace App\Filament\Resources\LoginHistories\Tables;

use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class LoginHistoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i:s')->sortable(),
                TextColumn::make('identifier')->label('Email/ID yang dicoba')->searchable(),
                TextColumn::make('user.name')->label('Pengguna')->placeholder('-'),
                IconColumn::make('successful')->label('Berhasil')->boolean(),
                TextColumn::make('failure_reason')->label('Alasan gagal')->placeholder('-'),
                TextColumn::make('ip_address')->label('IP'),
            ])
            ->filters([
                TernaryFilter::make('successful')->label('Status'),
            ]);
    }
}
