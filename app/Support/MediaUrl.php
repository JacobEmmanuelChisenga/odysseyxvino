<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class MediaUrl
{
    public static function placeholder(): string
    {
        return asset('images/odyssey-x-vino-logo.png');
    }

    /**
     * Filament FileUpload may persist a JSON array string; normalize to a single path/URL.
     */
    public static function normalizeStoredPath(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            $first = $value[0] ?? null;

            return is_string($first) && $first !== '' ? $first : null;
        }

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, '[')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                $first = $decoded[0] ?? null;

                return is_string($first) && $first !== '' ? $first : null;
            }
        }

        return $trimmed;
    }

    public static function resolve(mixed $path, string $disk = 'public'): ?string
    {
        $path = self::normalizeStoredPath($path);
        if ($path === null) {
            return null;
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        $relative = ltrim($path, '/');
        if (str_starts_with($relative, 'storage/')) {
            $relative = substr($relative, strlen('storage/'));
        }

        if (Storage::disk($disk)->exists($relative)) {
            return Storage::disk($disk)->url($relative);
        }

        // Still expose the expected public URL so clients can load after storage:link.
        return Storage::disk($disk)->url($relative);
    }
}