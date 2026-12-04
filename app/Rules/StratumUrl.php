<?php

namespace App\Rules;

use App\ValueObjects\StratumEndpoint;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts only stratum+tcp:// or stratum+ssl:// URLs with a host and port.
 * The host may be a domain, an IPv4 address, or a bracketed IPv6 address.
 * Example: stratum+tcp://eu.pool.example.com:3333.
 */
class StratumUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (StratumEndpoint::tryFrom($value) === null) {
            $fail('The :attribute must be a stratum+tcp:// or stratum+ssl:// URL with a host and port, e.g. stratum+tcp://pool.example.com:3333.');
        }
    }
}
