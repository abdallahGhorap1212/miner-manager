<?php

namespace App\Data;

/**
 * One miner as the rest of the app reads it. Built only from MinerResource.
 */
final readonly class MinerData
{
    public function __construct(
        public int $id,
        public int $userId,
        public string $name,
        public string $ipAddress,
        public string $poolUrl,
        public string $workerName,
    ) {}

    /**
     * @param  array{id: int, user_id: int, name: string, ip_address: string, pool_url: string, worker_name: string}  $payload
     */
    public static function fromResource(array $payload): self
    {
        return new self(
            id: $payload['id'],
            userId: $payload['user_id'],
            name: $payload['name'],
            ipAddress: $payload['ip_address'],
            poolUrl: $payload['pool_url'],
            workerName: $payload['worker_name'],
        );
    }
}
