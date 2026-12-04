<?php

namespace App\Data;

use App\ValueObjects\StratumEndpoint;
use InvalidArgumentException;

/**
 * Validated fields for a new miner. Built only from a form request, so a
 * service never reads raw input and cannot set user_id.
 */
final readonly class CreateMinerData
{
    public function __construct(
        public string $name,
        public string $ipAddress,
        public StratumEndpoint $poolUrl,
        public string $workerName,
    ) {}

    /**
     * @param  array{name: string, ip_address: string, pool_url: string, worker_name: string}  $validated
     */
    public static function fromValidated(array $validated): self
    {
        $poolUrl = StratumEndpoint::tryFrom($validated['pool_url']);

        if ($poolUrl === null) {
            throw new InvalidArgumentException('A miner requires a stratum pool URL.');
        }

        return new self(
            name: $validated['name'],
            ipAddress: $validated['ip_address'],
            poolUrl: $poolUrl,
            workerName: $validated['worker_name'],
        );
    }

    /**
     * @return array{name: string, ip_address: string, pool_url: string, worker_name: string}
     */
    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'ip_address' => $this->ipAddress,
            'pool_url' => $this->poolUrl->value,
            'worker_name' => $this->workerName,
        ];
    }
}
