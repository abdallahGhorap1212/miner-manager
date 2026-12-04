<?php

namespace App\Policies;

use App\Data\MinerData;
use App\Models\User;
use App\Specifications\MinerBelongsTo;

class MinerPolicy
{
    /**
     * Only the owner may see a miner's details and audit history.
     */
    public function view(User $user, MinerData $miner): bool
    {
        return MinerBelongsTo::user($user)->matches($miner->userId);
    }

    /**
     * Only the owner may change a miner (including its pool URL).
     */
    public function update(User $user, MinerData $miner): bool
    {
        return MinerBelongsTo::user($user)->matches($miner->userId);
    }
}
