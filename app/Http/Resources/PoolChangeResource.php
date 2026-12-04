<?php

namespace App\Http\Resources;

use App\Models\PoolChange;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Allowlist for one audit row. The actor is a name, not the user model.
 *
 * @mixin PoolChange
 */
class PoolChangeResource extends JsonResource
{
    /**
     * @return array{actor_name: string, changed_at: string|null, ip_address: string|null, old_pool_url: string, new_pool_url: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'actor_name' => (string) $this->user?->name,
            'changed_at' => $this->created_at?->toIso8601String(),
            'ip_address' => $this->ip_address,
            'old_pool_url' => (string) $this->old_pool_url,
            'new_pool_url' => (string) $this->new_pool_url,
        ];
    }
}
