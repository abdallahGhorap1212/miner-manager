<?php

namespace App\Data;

use Illuminate\Support\Collection;

/**
 * The miner screen: the rig itself and the audit rows under it.
 */
final readonly class MinerDetails
{
    /**
     * @param  Collection<int, PoolChangeData>  $changes
     */
    public function __construct(
        public MinerData $miner,
        public Collection $changes,
    ) {}
}
