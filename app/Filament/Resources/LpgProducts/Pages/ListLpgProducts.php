<?php

namespace App\Filament\Resources\LpgProducts\Pages;

use App\Filament\Resources\LpgProducts\LpgProductResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLpgProducts extends ListRecords
{
    protected static string $resource = LpgProductResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
