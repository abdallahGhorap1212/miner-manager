<?php

namespace App\Specifications;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The ownership rule for a miner, usable on one model or on a query.
 */
final readonly class MinerBelongsTo
{
    public function __construct(private int|string|null $userId) {}

    public static function user(User $user): self
    {
        return new self($user->id);
    }

    public function matches(int|string|null $ownerId): bool
    {
        return $this->userId === $ownerId;
    }

    public function isSatisfiedBy(Miner $miner): bool
    {
        return $this->matches($miner->user_id);
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function applyTo(Builder $query): Builder
    {
        return $query->where('user_id', $this->userId);
    }
}
