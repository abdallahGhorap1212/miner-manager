<?php

namespace App\Contracts\Repositories;

use App\Data\PoolChangeData;
use Illuminate\Support\Collection;

interface PoolChangeRepository
{
    /**
     * @param  list<int>  $minerIds
     */
    public function countForMiners(array $minerIds): int;

    /**
     * @return Collection<int, PoolChangeData>
     */
    public function recentFor(int $minerId, int $limit = 50): Collection;

    public function record(int $minerId, int $userId, string $oldPoolUrl, string $newPoolUrl, ?string $ipAddress): void;
}
