<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/** Resolves stored image paths to public URLs. */
class Media
{
    /**
     * Bundled images live in public/images ("images/…"); admin uploads live on
     * the "uploads" disk (public/uploads). Absolute URLs are returned as-is.
     */
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        if (str_starts_with($path, 'images/') || str_starts_with($path, '/images/')) {
            return asset(ltrim($path, '/'));
        }

        return Storage::disk('uploads')->url($path);
    }

    /** Splits a "one item per line" text field into clean items. */
    public static function lines(?string $text): array
    {
        if (! $text) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($line) => trim(preg_replace('/^[-•*]\s*/u', '', $line)),
            preg_split('/\r\n|\r|\n/', $text),
        )));
    }
}
