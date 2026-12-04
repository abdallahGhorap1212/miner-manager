<?php

namespace App\Contracts;

use Symfony\Component\HttpFoundation\StreamedResponse;

interface PrivateFileStore
{
    public function put(string $path, string $contents): void;

    public function delete(string $path): void;

    public function exists(string $path): bool;

    /**
     * @param  array<string, string>  $headers
     */
    public function response(string $path, string $name, array $headers): StreamedResponse;
}
