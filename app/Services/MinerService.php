<?php

namespace App\Services;

use App\Contracts\Repositories\MinerRepository;
use App\Contracts\Repositories\PoolChangeRepository;
use App\Data\CreateMinerData;
use App\Data\FleetOverview;
use App\Data\MinerData;
use App\Data\MinerDetails;
use Illuminate\Support\Collection;

final class MinerService
{
    public function __construct(
        private MinerRepository $miners,
        private PoolChangeRepository $poolChanges,
    ) {}

    public function fleetFor(int $ownerId): FleetOverview
    {
        $miners = $this->miners->latestFor($ownerId);

        return new FleetOverview(
            miners: $miners,
            rigCount: $miners->count(),
            poolCount: $miners->unique(fn (MinerData $miner): string => $miner->poolUrl)->count(),
            changeCount: $this->poolChanges->countForMiners($this->ids($miners)),
        );
    }

    public function create(int $ownerId, CreateMinerData $data): MinerData
    {
        return $this->miners->createFor($ownerId, $data);
    }

    public function details(int $ownerId, int $id): MinerDetails
    {
        $miner = $this->miners->findOwned($ownerId, $id);

        return new MinerDetails(
            miner: $miner,
            changes: $this->poolChanges->recentFor($miner->id),
        );
    }

    /**
     * @param  Collection<int, MinerData>  $miners
     * @return list<int>
     */
    private function ids(Collection $miners): array
    {
        return array_values($miners->map(fn (MinerData $miner): int => $miner->id)->all());
    }
}
