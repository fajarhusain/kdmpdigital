<?php

namespace App\Filament\Resources\Fertilizers\Pages;

use App\Filament\Resources\Fertilizers\FertilizerResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFertilizer extends EditRecord
{
    protected static string $resource = FertilizerResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
