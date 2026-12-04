<?php

namespace App\Http\Resources;

use App\Models\Miner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Allowlist for a miner. Extra columns on the model are not part of this payload.
 *
 * @mixin Miner
 */
class MinerResource extends JsonResource
{
    /**
     * @return array{id: int, user_id: int, name: string, ip_address: string, pool_url: string, worker_name: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'user_id' => (int) $this->user_id,
            'name' => (string) $this->name,
            'ip_address' => (string) $this->ip_address,
            'pool_url' => (string) $this->pool_url,
            'worker_name' => (string) $this->worker_name,
        ];
    }
}
