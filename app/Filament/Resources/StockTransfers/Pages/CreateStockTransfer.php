<?php

namespace App\Filament\Resources\StockTransfers\Pages;

use App\Filament\Resources\StockTransfers\StockTransferResource;
use App\Models\User;
use App\Services\Dispatch\StockTransferService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateStockTransfer extends CreateRecord
{
    protected static string $resource = StockTransferResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        return app(StockTransferService::class)->create(
            $user,
            (int) $data['from_warehouse_id'],
            (int) $data['to_warehouse_id'],
            $data['items'] ?? [],
            $data['notes'] ?? null,
        );
    }
}
