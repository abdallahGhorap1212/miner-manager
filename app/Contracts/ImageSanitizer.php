<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;

interface ImageSanitizer
{
    /**
     * Decode an upload and return the bytes of a new WebP image.
     */
    public function sanitize(UploadedFile $file): string;
}
