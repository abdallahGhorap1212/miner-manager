<?php

namespace App\Images;

use App\Exceptions\InvalidImageException;
use GdImage;

/**
 * Writes a new WebP from pixels. Metadata and anything appended to the original file is not copied.
 */
final class WebpEncoder
{
    public function encode(GdImage $image, int $quality = 85): string
    {
        ob_start();
        imagewebp($image, null, $quality);
        $bytes = (string) ob_get_clean();

        if ($bytes === '') {
            throw new InvalidImageException('The image could not be encoded.');
        }

        return $bytes;
    }
}
