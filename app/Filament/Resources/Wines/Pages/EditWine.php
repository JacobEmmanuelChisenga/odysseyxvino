<?php

namespace App\Filament\Resources\Wines\Pages;

use App\Filament\Resources\Wines\WineResource;
use App\Models\WineImage;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditWine extends EditRecord
{
    protected static string $resource = WineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $this->ensureSinglePrimaryImage();
    }

    private function ensureSinglePrimaryImage(): void
    {
        $wine = $this->record;
        $images = $wine->images()->orderByDesc('is_primary')->orderBy('sort_order')->get();

        if ($images->isEmpty()) {
            return;
        }

        $primary = $images->firstWhere('is_primary', true) ?? $images->first();

        WineImage::query()
            ->where('wine_id', $wine->id)
            ->update(['is_primary' => false]);

        $primary->update(['is_primary' => true]);
    }
}
