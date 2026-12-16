<?php

namespace App\Filament\Resources\People\Pages;

use App\Filament\Resources\People\PersonResource;
use App\Modules\Core\Services\PersonService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditPerson extends EditRecord
{
    protected static string $resource = PersonResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(PersonService::class)->update($record, $data, $data['reason'] ?? null, auth()->user());
    }
}
