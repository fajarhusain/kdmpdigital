<?php

namespace App\Filament\Resources\Families\Pages;

use App\Filament\Resources\Families\FamilyResource;
use App\Modules\Core\Services\FamilyService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateFamily extends CreateRecord
{
    protected static string $resource = FamilyResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(FamilyService::class)->create($data, auth()->id());
    }
}
