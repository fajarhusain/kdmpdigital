<?php

namespace App\Filament\Resources\Farmers\Pages;

use App\Filament\Resources\Farmers\FarmerResource;
use App\Modules\Fertilizer\Services\FarmerService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateFarmer extends CreateRecord
{
    protected static string $resource = FarmerResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(FarmerService::class)->create($data, auth()->user());
    }
}
