<?php

namespace App\Data;

use Illuminate\Support\Carbon;

/**
 * One audit row as the screen reads it. Built only from PoolChangeResource.
 */
final readonly class PoolChangeData
{
    public function __construct(
        public string $actorName,
        public ?Carbon $changedAt,
        public ?string $ipAddress,
        public string $oldPoolUrl,
        public string $newPoolUrl,
    ) {}

    /**
     * @param  array{actor_name: string, changed_at: string|null, ip_address: string|null, old_pool_url: string, new_pool_url: string}  $payload
     */
    public static function fromResource(array $payload): self
    {
        return new self(
            actorName: $payload['actor_name'],
            changedAt: $payload['changed_at'] === null ? null : Carbon::parse($payload['changed_at']),
            ipAddress: $payload['ip_address'],
            oldPoolUrl: $payload['old_pool_url'],
            newPoolUrl: $payload['new_pool_url'],
        );
    }

    public function changedAtLabel(): string
    {
        return $this->changedAt?->timezone((string) config('app.timezone'))->format('Y-m-d H:i') ?? '';
    }
}
