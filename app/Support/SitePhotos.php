<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

final class SitePhotos
{
    private const UPLOADS = 'uploads';

    public const RULES = ['nullable', 'image', 'mimes:jpg,png,webp', 'max:5120', 'dimensions:min_width=200,min_height=200,max_width=8000,max_height=8000'];

    public const MESSAGES = [
        'photo.max' => 'This photo is over 5 MB. Please choose a smaller one.',
        'photo.uploaded' => 'This photo is too large to upload. Please choose a smaller one.',
        'photo.dimensions' => 'Please choose a photo at least 200 pixels wide and tall.',
        'photo.*' => 'Please choose a JPG, PNG or WebP photo.',
    ];

    public static function store(UploadedFile $photo): string
    {
        return $photo->store(self::UPLOADS, 'photos');
    }

    /** Photos that came with the site stay, because other pages may show them. */
    public static function discard(?string $path): void
    {
        if ($path !== null && str_starts_with($path, self::UPLOADS.'/')) {
            Storage::disk('photos')->delete($path);
        }
    }

    public static function url(string $path): string
    {
        return Storage::disk('photos')->url($path);
    }
}
