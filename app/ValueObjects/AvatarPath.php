<?php

namespace App\ValueObjects;

use Illuminate\Support\Str;

/**
 * Where a profile picture is stored. The name is generated here, never taken from the client.
 */
final readonly class AvatarPath
{
    private function __construct(public string $value) {}

    public static function generate(): self
    {
        return new self('avatars/'.Str::uuid()->toString().'.webp');
    }
}
