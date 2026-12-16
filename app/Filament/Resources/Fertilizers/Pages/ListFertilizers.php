<?php

namespace App\Filament\Resources\Fertilizers\Pages;

use App\Filament\Resources\Fertilizers\FertilizerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFertilizers extends ListRecords
{
    protected static string $resource = FertilizerResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
