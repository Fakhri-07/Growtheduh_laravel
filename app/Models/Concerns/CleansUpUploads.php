<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

/**
 * Deletes replaced or orphaned admin uploads from the "uploads" disk so old
 * images don't pile up on the hosting account. Bundled images ("images/…")
 * are never touched. Models list their file columns in $uploadColumns.
 */
trait CleansUpUploads
{
    protected static function bootCleansUpUploads(): void
    {
        static::updated(function ($model) {
            foreach ($model->uploadColumns as $column) {
                if ($model->wasChanged($column)) {
                    static::deleteUpload($model->getOriginal($column));
                }
            }
        });

        static::deleted(function ($model) {
            foreach ($model->uploadColumns as $column) {
                static::deleteUpload($model->getAttribute($column));
            }
        });
    }

    protected static function deleteUpload(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'images/') && ! str_starts_with($path, 'http')) {
            Storage::disk('uploads')->delete($path);
        }
    }
}
