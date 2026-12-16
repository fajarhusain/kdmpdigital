<?php

namespace App\Filament\Resources\LpgRegistrations\Pages;

use App\Filament\Resources\LpgRegistrations\LpgRegistrationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLpgRegistrations extends ListRecords
{
    protected static string $resource = LpgRegistrationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
