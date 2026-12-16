<?php

namespace App\Filament\Resources\LpgQuotaPolicies\Pages;

use App\Filament\Resources\LpgQuotaPolicies\LpgQuotaPolicyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLpgQuotaPolicies extends ListRecords
{
    protected static string $resource = LpgQuotaPolicyResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
