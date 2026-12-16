<?php

namespace App\Filament\Resources\People\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PersonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas')
                    ->description('NIK disimpan terenkripsi dan hanya ditampilkan tersamar.')
                    ->schema([
                        TextInput::make('nik')
                            ->label('NIK')
                            ->required(fn ($record): bool => $record === null)
                            ->length(16)
                            ->numeric()
                            ->helperText('16 digit. Kosongkan bila tidak diubah.')
                            ->dehydrated(fn (?string $state): bool => filled($state)),
                        TextInput::make('name')->label('Nama lengkap')->required()->maxLength(150),
                        TextInput::make('birth_place')->label('Tempat lahir')->maxLength(100),
                        DatePicker::make('birth_date')->label('Tanggal lahir')->maxDate(now()),
                        Select::make('gender')->label('Jenis kelamin')
                            ->options(['L' => 'Laki-laki', 'P' => 'Perempuan']),
                        TextInput::make('phone')->label('Nomor telepon')->tel()->maxLength(20),
                    ])->columns(2),
                Section::make('Koreksi data')
                    ->description('Wajib diisi bila mengubah NIK, nama, tempat, atau tanggal lahir.')
                    ->schema([
                        Textarea::make('reason')->label('Alasan koreksi')->rows(2)->columnSpanFull(),
                    ]),
                Section::make('Alamat')
                    ->schema([
                        Textarea::make('address')->label('Alamat')->rows(2)->columnSpanFull(),
                        TextInput::make('village')->label('Desa'),
                        TextInput::make('district')->label('Kecamatan'),
                        TextInput::make('regency')->label('Kabupaten'),
                        TextInput::make('province')->label('Provinsi'),
                    ])->columns(2),
            ]);
    }
}
