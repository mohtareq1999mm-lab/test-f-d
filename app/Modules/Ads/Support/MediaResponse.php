<?php

namespace App\Modules\Ads\Support;

use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Private files (a payment proof, an invoice PDF) are never linked straight
 * from storage: they leave through a route that checked who is asking.
 */
class MediaResponse
{
    public static function file(Media $media): StreamedResponse
    {
        return Storage::disk($media->disk)
            ->response($media->getPathRelativeToRoot(), $media->file_name);
    }
}
