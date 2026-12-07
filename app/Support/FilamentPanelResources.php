<?php

namespace App\Support;

use Filament\Facades\Filament;
use Filament\Resources\Resource;

class FilamentPanelResources
{
    public static function isRegistered(string $resourceClass): bool
    {
        $panel = Filament::getCurrentPanel();

        if (! $panel || ! is_subclass_of($resourceClass, Resource::class)) {
            return false;
        }

        return in_array($resourceClass, $panel->getResources(), true);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function urlIfRegistered(string $resourceClass, string $name = 'index', array $parameters = []): ?string
    {
        if (! static::isRegistered($resourceClass)) {
            return null;
        }

        return $resourceClass::getUrl($name, $parameters);
    }
}
