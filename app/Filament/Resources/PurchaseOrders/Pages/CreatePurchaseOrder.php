<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Modules\Retail\Services\PurchaseService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePurchaseOrder extends CreateRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(PurchaseService::class)->createOrder(
            (int) $data['supplier_id'],
            (int) $data['warehouse_id'],
            $data['items'] ?? [],
            auth()->user(),
            $data['expected_at'] ?? null,
            $data['notes'] ?? null,
        );
    }
}
