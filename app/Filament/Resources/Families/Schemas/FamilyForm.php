<?php

namespace App\Filament\Resources\Families\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FamilyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Kartu Keluarga')
                    ->description('Nomor KK disimpan terenkripsi dan hanya ditampilkan tersamar.')
                    ->schema([
                        TextInput::make('kk_number')
                            ->label('Nomor KK')
                            ->required()
                            ->length(16)
                            ->numeric()
                            ->visible(fn ($record): bool => $record === null)
                            ->dehydrated(fn ($record): bool => $record === null),
                        Select::make('head_person_id')
                            ->label('Kepala keluarga')
                            ->relationship('head', 'name')
                            ->searchable()
                            ->preload(),
                        TextInput::make('village')->label('Desa'),
                        TextInput::make('district')->label('Kecamatan'),
                        TextInput::make('regency')->label('Kabupaten'),
                        TextInput::make('province')->label('Provinsi'),
                        Textarea::make('address')->label('Alamat')->rows(2)->columnSpanFull(),
                        Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
                    ])->columns(2),
            ]);
    }
}
