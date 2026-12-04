<?php

namespace App\Data;

use Illuminate\Support\Collection;

/**
 * What the fleet screen renders: the owner's rigs and three counts derived from them.
 */
final readonly class FleetOverview
{
    /**
     * @param  Collection<int, MinerData>  $miners
     */
    public function __construct(
        public Collection $miners,
        public int $rigCount,
        public int $poolCount,
        public int $changeCount,
    ) {}
}
