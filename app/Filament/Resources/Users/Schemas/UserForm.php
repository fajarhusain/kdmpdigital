<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama lengkap')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('phone')
                            ->label('Nomor telepon')
                            ->tel()
                            ->maxLength(20),
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->minLength(12)
                            ->helperText('Kosongkan saat mengubah data bila password tidak diganti. Minimal 12 karakter.')
                            ->required(fn ($record): bool => $record === null)
                            ->dehydrated(fn (?string $state): bool => filled($state)),
                        Toggle::make('is_active')
                            ->label('Akun aktif')
                            ->default(true)
                            ->helperText('Akun nonaktif tidak dapat login.'),
                    ])->columns(2),
                Section::make('Hak akses')
                    ->schema([
                        Select::make('roles')
                            ->label('Role')
                            ->relationship('roles', 'name')
                            ->multiple()
                            ->preload()
                            ->required(),
                        Select::make('businessUnits')
                            ->label('Unit usaha')
                            ->relationship('businessUnits', 'name')
                            ->multiple()
                            ->preload(),
                    ])->columns(2),
            ]);
    }
}
