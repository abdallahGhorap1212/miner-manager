<?php

namespace App\Services;

use App\Contracts\ImageSanitizer;
use App\Images\ImageDecoder;
use App\Images\ImageScaler;
use App\Images\WebpEncoder;
use Illuminate\Http\UploadedFile;

/**
 * Runs the avatar pipeline: decode the pixels, fit them, then encode a new WebP.
 * EXIF, comments, and anything appended to the original file are dropped.
 */
class AvatarImageSanitizer implements ImageSanitizer
{
    public const MAX_DIMENSION = 512;

    public function __construct(
        private ImageDecoder $decoder,
        private ImageScaler $scaler,
        private WebpEncoder $encoder,
    ) {}

    public function sanitize(UploadedFile $file): string
    {
        $source = $this->decoder->decode($file);

        try {
            $fitted = $this->scaler->fit($source, self::MAX_DIMENSION);
        } finally {
            imagedestroy($source);
        }

        try {
            return $this->encoder->encode($fitted);
        } finally {
            imagedestroy($fitted);
        }
    }
}
