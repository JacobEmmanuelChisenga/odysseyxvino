<?php

namespace App\Filament\Resources\Packages\Pages\Concerns;

trait SyncsPackageAddons
{
    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['addonLinks']);

        return $data;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (! $this->record) {
            return $data;
        }

        $this->record->load('experienceAddons');
        $data['addonLinks'] = $this->record->experienceAddons->map(fn ($addon) => [
            'experience_addon_id' => $addon->id,
            'price_override' => $addon->pivot->price_override,
            'is_available' => (bool) $addon->pivot->is_available,
        ])->values()->all();

        return $data;
    }

    protected function syncPackageAddons(): void
    {
        $links = $this->form->getState()['addonLinks'] ?? [];
        $sync = [];

        foreach ($links as $link) {
            $addonId = $link['experience_addon_id'] ?? null;
            if (! $addonId) {
                continue;
            }

            $sync[(int) $addonId] = [
                'price_override' => $link['price_override'] ?? null,
                'is_available' => (bool) ($link['is_available'] ?? true),
            ];
        }

        $this->record->experienceAddons()->sync($sync);
    }
}
