<?php

namespace App\Images;

use App\Exceptions\InvalidImageException;
use GdImage;
use Illuminate\Http\UploadedFile;

/**
 * Turns upload bytes into a GD image, or refuses them.
 */
final class ImageDecoder
{
    private const ALLOWED_IMAGE_TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    public function decode(UploadedFile $file): GdImage
    {
        $path = $file->getRealPath();
        $imageInfo = $path === false ? false : @getimagesize($path);

        if ($imageInfo === false || ! in_array($imageInfo[2], self::ALLOWED_IMAGE_TYPES, true)) {
            throw new InvalidImageException('The file is not a valid JPEG, PNG or WebP image.');
        }

        $source = @imagecreatefromstring((string) file_get_contents($path));

        if (! $source instanceof GdImage) {
            throw new InvalidImageException('The image could not be decoded.');
        }

        return $source;
    }
}
