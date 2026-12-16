<?php

namespace App\Filament\Resources\Families\RelationManagers;

use App\Modules\Core\Models\FamilyMember;
use App\Modules\Core\Models\Person;
use App\Modules\Core\Services\FamilyService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MembersRelationManager extends RelationManager
{
    protected static string $relationship = 'memberships';

    protected static ?string $title = 'Anggota Keluarga';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('person.name')->label('Nama'),
                TextColumn::make('relation')->label('Hubungan'),
                IconColumn::make('is_dependent')->label('Tanggungan')->boolean(),
            ])
            ->headerActions([
                Action::make('addMember')
                    ->label('Tambah Anggota')
                    ->icon('heroicon-o-user-plus')
                    ->visible(fn (): bool => auth()->user()?->can('people.update') ?? false)
                    ->form([
                        Select::make('person_id')
                            ->label('Warga')
                            ->options(fn (): array => Person::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->required(),
                        Select::make('relation')
                            ->label('Hubungan')
                            ->options(array_combine(FamilyMember::RELATIONS, array_map(
                                fn (string $relation): string => str_replace('_', ' ', ucfirst($relation)),
                                FamilyMember::RELATIONS,
                            )))
                            ->required(),
                        Toggle::make('is_dependent')->label('Tanggungan'),
                    ])
                    ->action(function (array $data): void {
                        app(FamilyService::class)->addMember(
                            $this->getOwnerRecord(),
                            Person::query()->findOrFail($data['person_id']),
                            $data['relation'],
                            (bool) ($data['is_dependent'] ?? false),
                            auth()->id(),
                        );
                    }),
            ]);
    }
}
