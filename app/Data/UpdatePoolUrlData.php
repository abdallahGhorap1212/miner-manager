<?php

namespace App\Data;

use App\ValueObjects\StratumEndpoint;
use InvalidArgumentException;

/**
 * The only field a pool change may carry. Worker name is not part of this DTO.
 */
final readonly class UpdatePoolUrlData
{
    public function __construct(public StratumEndpoint $poolUrl) {}

    /**
     * @param  array{pool_url: string}  $validated
     */
    public static function fromValidated(array $validated): self
    {
        $poolUrl = StratumEndpoint::tryFrom($validated['pool_url']);

        if ($poolUrl === null) {
            throw new InvalidArgumentException('A pool change requires a stratum pool URL.');
        }

        return new self($poolUrl);
    }
}
