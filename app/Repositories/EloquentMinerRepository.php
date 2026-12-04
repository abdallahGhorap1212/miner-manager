<?php

namespace App\Repositories;

use App\Contracts\Repositories\MinerRepository;
use App\Data\CreateMinerData;
use App\Data\MinerData;
use App\Http\Resources\MinerResource;
use App\Models\Miner;
use App\Specifications\MinerBelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class EloquentMinerRepository implements MinerRepository
{
    public function latestFor(int $ownerId): Collection
    {
        return $this->owned($ownerId)
            ->latest()
            ->get()
            ->map(fn (Miner $miner): MinerData => $this->present($miner));
    }

    public function findOwned(int $ownerId, int $id): MinerData
    {
        return $this->present($this->owned($ownerId)->whereKey($id)->firstOrFail());
    }

    public function createFor(int $ownerId, CreateMinerData $data): MinerData
    {
        $miner = new Miner($data->toAttributes());
        $miner->user_id = $ownerId;
        $miner->save();

        return $this->present($miner);
    }

    public function lockOwned(int $ownerId, int $id): MinerData
    {
        return $this->present(
            $this->owned($ownerId)->whereKey($id)->lockForUpdate()->firstOrFail(),
        );
    }

    public function updatePoolUrl(int $ownerId, int $id, string $currentUrl, string $poolUrl): bool
    {
        $updated = $this->owned($ownerId)
            ->whereKey($id)
            ->where('pool_url', $currentUrl)
            ->update(['pool_url' => $poolUrl]);

        return $updated === 1;
    }

    private function present(Miner $miner): MinerData
    {
        return MinerData::fromResource(MinerResource::make($miner)->resolve());
    }

    /**
     * @return Builder<Miner>
     */
    private function owned(int $ownerId): Builder
    {
        return (new MinerBelongsTo($ownerId))->applyTo(Miner::query());
    }
}
