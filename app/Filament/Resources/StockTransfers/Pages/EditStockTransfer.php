<?php

namespace App\Filament\Resources\StockTransfers\Pages;

use App\Filament\Resources\StockTransfers\StockTransferResource;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\Dispatch\StockTransferService;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditStockTransfer extends EditRecord
{
    protected static string $resource = StockTransferResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var StockTransfer $record */
        $record = $this->record;
        $data['items'] = $record->items->map(fn ($item) => [
            'wine_variant_id' => $item->wine_variant_id,
            'quantity' => $item->quantity_requested,
        ])->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $user = auth()->user();
        if (! $user instanceof User || ! $record instanceof StockTransfer) {
            abort(403);
        }

        return app(StockTransferService::class)->update(
            $user,
            $record,
            (int) $data['from_warehouse_id'],
            (int) $data['to_warehouse_id'],
            $data['items'] ?? [],
            $data['notes'] ?? null,
        );
    }
}
