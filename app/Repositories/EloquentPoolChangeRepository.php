<?php

namespace App\Repositories;

use App\Contracts\Repositories\PoolChangeRepository;
use App\Data\PoolChangeData;
use App\Http\Resources\PoolChangeResource;
use App\Models\PoolChange;
use Illuminate\Support\Collection;

final class EloquentPoolChangeRepository implements PoolChangeRepository
{
    public function countForMiners(array $minerIds): int
    {
        if ($minerIds === []) {
            return 0;
        }

        return PoolChange::query()->whereIn('miner_id', $minerIds)->count();
    }

    public function recentFor(int $minerId, int $limit = 50): Collection
    {
        return PoolChange::query()
            ->where('miner_id', $minerId)
            ->with('user:id,name')
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (PoolChange $change): PoolChangeData => PoolChangeData::fromResource(
                PoolChangeResource::make($change)->resolve(),
            ));
    }

    public function record(int $minerId, int $userId, string $oldPoolUrl, string $newPoolUrl, ?string $ipAddress): void
    {
        PoolChange::query()->create([
            'miner_id' => $minerId,
            'user_id' => $userId,
            'old_pool_url' => $oldPoolUrl,
            'new_pool_url' => $newPoolUrl,
            'ip_address' => $ipAddress,
        ]);
    }
}
