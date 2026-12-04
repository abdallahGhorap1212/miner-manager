<?php

namespace App\Services;

use App\Contracts\Repositories\MinerRepository;
use App\Contracts\Repositories\PoolChangeRepository;
use App\Data\UpdatePoolUrlData;
use App\ValueObjects\PoolUrlChange;
use Illuminate\Support\Facades\DB;

/**
 * Changes one pool URL and appends the audit row in the same transaction.
 * A repeat of the current URL writes nothing.
 */
final class PoolChangeService
{
    public function __construct(
        private MinerRepository $miners,
        private PoolChangeRepository $poolChanges,
    ) {}

    public function change(int $actorId, int $minerId, UpdatePoolUrlData $data, ?string $ipAddress): bool
    {
        return DB::transaction(function () use ($actorId, $minerId, $data, $ipAddress): bool {
            $lockedMiner = $this->miners->lockOwned($actorId, $minerId);
            $change = PoolUrlChange::decide($lockedMiner->poolUrl, $data->poolUrl);

            if (! $change->changed) {
                return false;
            }

            $updated = $this->miners->updatePoolUrl(
                $actorId,
                $lockedMiner->id,
                $change->previousUrl,
                $change->nextUrl,
            );

            if (! $updated) {
                return false;
            }

            $this->poolChanges->record(
                $lockedMiner->id,
                $actorId,
                $change->previousUrl,
                $change->nextUrl,
                $ipAddress,
            );

            return true;
        });
    }
}
