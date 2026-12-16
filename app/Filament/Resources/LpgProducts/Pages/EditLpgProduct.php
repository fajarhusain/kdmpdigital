<?php

namespace App\Filament\Resources\LpgProducts\Pages;

use App\Filament\Resources\LpgProducts\LpgProductResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLpgProduct extends EditRecord
{
    protected static string $resource = LpgProductResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
