<?php

namespace App\ValueObjects;

/**
 * A stratum pool endpoint. Only stratum+tcp or stratum+ssl, with a host and a port.
 * The original text is kept, so an uppercase scheme stays as the client sent it.
 */
final readonly class StratumEndpoint
{
    private function __construct(public string $value) {}

    public static function tryFrom(mixed $value): ?self
    {
        if (! is_string($value) || ! self::isValid($value)) {
            return null;
        }

        return new self($value);
    }

    private static function isValid(string $value): bool
    {
        if (preg_match('#\Astratum\+(tcp|ssl)://(.+):(\d{1,5})/?\z#i', $value, $matches) !== 1) {
            return false;
        }

        [, , $host, $port] = $matches;

        if ((int) $port < 1 || (int) $port > 65535) {
            return false;
        }

        if (str_contains($host, '@') || str_contains($host, '/') || str_contains($host, ' ')) {
            return false;
        }

        if (str_starts_with($host, '[')) {
            return str_ends_with($host, ']')
                && filter_var(substr($host, 1, -1), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
        }

        return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
            || (filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false && str_contains($host, '.'));
    }
}
