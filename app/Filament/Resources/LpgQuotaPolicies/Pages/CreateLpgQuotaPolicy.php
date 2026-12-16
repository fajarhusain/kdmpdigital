<?php

namespace App\Filament\Resources\LpgQuotaPolicies\Pages;

use App\Filament\Resources\LpgQuotaPolicies\LpgQuotaPolicyResource;
use App\Modules\LPG\Services\QuotaPolicyService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateLpgQuotaPolicy extends CreateRecord
{
    protected static string $resource = LpgQuotaPolicyResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(QuotaPolicyService::class)->activate($data, auth()->user());
    }
}
