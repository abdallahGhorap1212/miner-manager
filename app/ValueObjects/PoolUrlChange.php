<?php

namespace App\ValueObjects;

/**
 * The decision to move a miner to another pool, or to leave it where it is.
 */
final readonly class PoolUrlChange
{
    private function __construct(
        public bool $changed,
        public string $previousUrl,
        public string $nextUrl,
    ) {}

    public static function decide(string $currentUrl, StratumEndpoint $next): self
    {
        if ($currentUrl === $next->value) {
            return self::unchanged($currentUrl);
        }

        return self::to($currentUrl, $next->value);
    }

    public static function unchanged(string $url): self
    {
        return new self(false, $url, $url);
    }

    public static function to(string $previousUrl, string $nextUrl): self
    {
        return new self(true, $previousUrl, $nextUrl);
    }
}
