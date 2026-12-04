<?php

namespace App\Storage;

use App\Contracts\PrivateFileStore;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Adapter over the private local disk.
 */
final class LocalPrivateFileStore implements PrivateFileStore
{
    public function put(string $path, string $contents): void
    {
        Storage::disk('local')->put($path, $contents);
    }

    public function delete(string $path): void
    {
        Storage::disk('local')->delete($path);
    }

    public function exists(string $path): bool
    {
        return Storage::disk('local')->exists($path);
    }

    public function response(string $path, string $name, array $headers): StreamedResponse
    {
        return Storage::disk('local')->response($path, $name, $headers);
    }
}
