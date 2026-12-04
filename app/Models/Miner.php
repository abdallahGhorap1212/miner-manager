<?php

namespace App\Models;

use App\Specifications\MinerBelongsTo;
use Database\Factories\MinerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'ip_address', 'pool_url', 'worker_name'])]
class Miner extends Model
{
    /** @use HasFactory<MinerFactory> */
    use HasFactory;

    /**
     * A miner URL only resolves for its owner. Another user's id is a 404,
     * so the response does not confirm that the miner exists.
     *
     * @param  Builder<static>  $query
     * @param  mixed  $value
     * @return Builder<static>
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return (new MinerBelongsTo(auth()->id()))->applyTo(
            parent::resolveRouteBindingQuery($query, $value, $field),
        );
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
        ];
    }

    /**
     * @return HasMany<PoolChange, $this>
     */
    public function poolChanges(): HasMany
    {
        return $this->hasMany(PoolChange::class)->latest('created_at')->latest('id');
    }
}
