<?php

namespace App\Contracts\Repositories;

use App\Data\CreateMinerData;
use App\Data\MinerData;
use Illuminate\Support\Collection;

interface MinerRepository
{
    /**
     * @return Collection<int, MinerData>
     */
    public function latestFor(int $ownerId): Collection;

    public function findOwned(int $ownerId, int $id): MinerData;

    public function createFor(int $ownerId, CreateMinerData $data): MinerData;

    /**
     * Locks the owner's row for the surrounding transaction and returns its data.
     */
    public function lockOwned(int $ownerId, int $id): MinerData;

    /**
     * Writes the new pool URL only when this owner still has the expected URL.
     * A concurrent change updates zero rows, so the audit entry is not written.
     */
    public function updatePoolUrl(int $ownerId, int $id, string $currentUrl, string $poolUrl): bool;
}
