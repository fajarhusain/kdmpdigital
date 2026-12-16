<?php

namespace App\Filament\Resources\LpgRegistrations\Pages;

use App\Filament\Resources\LpgRegistrations\LpgRegistrationResource;
use App\Modules\LPG\Services\RegistrationService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateLpgRegistration extends CreateRecord
{
    protected static string $resource = LpgRegistrationResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(RegistrationService::class)->register($data, auth()->user());
    }
}
