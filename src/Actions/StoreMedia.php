<?php

namespace Shazzoo\ContentCatalogApi\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Shazzoo\ContentCatalogApi\Support\Resources\ResourceTransformer;

/**
 * Puts an uploaded image in the media library. The media observer moves the
 * file to media/{id}/ once the record exists.
 */
final class StoreMedia
{
    public function store(UploadedFile $file, ?string $alt, ?string $title): Model
    {
        $disk = 'public';
        $extension = strtolower($file->guessExtension() ?? $file->getClientOriginalExtension());
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: Str::random(12);
        $path = $file->storeAs((string) config('shazzoo_media.directory', 'media'), Str::uuid().'.'.$extension, $disk);
        [$width, $height] = @getimagesize($file->getRealPath()) ?: [null, null];

        $media = new (ResourceTransformer::MEDIA_MODEL);
        $media->forceFill([
            'disk' => $disk,
            'directory' => dirname($path),
            'visibility' => 'public',
            'name' => $name,
            'path' => $path,
            'width' => $width,
            'height' => $height,
            'size' => $file->getSize(),
            'type' => $file->getMimeType(),
            'ext' => $extension,
            'alt' => $alt,
            'title' => $title,
            'file_hash' => md5_file($file->getRealPath()),
        ]);
        $media->save();

        return $media->refresh();
    }
}
