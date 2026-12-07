<?php

namespace App\Support;

use App\Models\Wine;
use Illuminate\Support\Facades\Storage;

class WineImageUrl
{
    public static function placeholder(?string $name = null): string
    {
        return MediaUrl::placeholder();
    }

    public static function resolve(?string $path, ?string $name = null, string $disk = 'public'): ?string
    {
        return MediaUrl::resolve($path, $disk);
    }

    public static function forWine(Wine $wine): string
    {
        $primary = $wine->images->firstWhere('is_primary', true) ?? $wine->images->first();

        return self::resolve($primary?->image_path, $wine->name)
            ?? self::placeholder($wine->name);
    }

    /**
     * State for Filament image columns: a resolvable path/URL, or null to use the placeholder.
     */
    public static function columnState(Wine $wine, string $disk = 'public'): ?string
    {
        $primary = $wine->images->firstWhere('is_primary', true) ?? $wine->images->first();
        $path = $primary?->image_path;

        if ($path === null || trim($path) === '') {
            return null;
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        return Storage::disk($disk)->exists($path) ? $path : null;
    }
}
