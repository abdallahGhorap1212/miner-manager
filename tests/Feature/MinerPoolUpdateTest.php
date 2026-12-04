<?php

namespace Tests\Feature;

use App\Contracts\Repositories\PoolChangeRepository;
use App\Models\Miner;
use App\Models\User;
use App\Repositories\EloquentPoolChangeRepository;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class MinerPoolUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_change_the_pool_url_and_the_change_is_audited(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create([
            'pool_url' => 'stratum+tcp://old.pool.example:3333',
            'worker_name' => 'rig-1',
        ]);

        $this->actingAs($owner)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->patch(route('miners.pool.update', $miner), [
                'pool_url' => 'stratum+ssl://new.pool.example:4444',
                'worker_name' => 'hacked',
            ])
            ->assertRedirect(route('miners.show', $miner))
            ->assertSessionHas('status', 'Pool URL updated.');

        $miner->refresh();

        $this->assertSame('stratum+ssl://new.pool.example:4444', $miner->pool_url);
        $this->assertSame('rig-1', $miner->worker_name);
        $this->assertDatabaseHas('pool_changes', [
            'miner_id' => $miner->id,
            'user_id' => $owner->id,
            'old_pool_url' => 'stratum+tcp://old.pool.example:3333',
            'new_pool_url' => 'stratum+ssl://new.pool.example:4444',
            'ip_address' => '203.0.113.10',
        ]);
    }

    public function test_submitting_the_same_pool_url_does_not_write_an_audit_row(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create([
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
        ]);

        $this->actingAs($owner)
            ->patch(route('miners.pool.update', $miner), [
                'pool_url' => 'stratum+tcp://pool.example.com:3333',
            ])
            ->assertRedirect(route('miners.show', $miner))
            ->assertSessionHas('status', 'The pool URL is unchanged.');

        $this->assertDatabaseCount('pool_changes', 0);
    }

    public function test_a_failed_audit_write_rolls_the_pool_change_back(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create([
            'pool_url' => 'stratum+tcp://old.pool.example:3333',
        ]);

        $this->app->singleton(PoolChangeRepository::class, function (): PoolChangeRepository {
            return new class(new EloquentPoolChangeRepository) implements PoolChangeRepository
            {
                public function __construct(private EloquentPoolChangeRepository $inner) {}

                public function countForMiners(array $minerIds): int
                {
                    return $this->inner->countForMiners($minerIds);
                }

                public function recentFor(int $minerId, int $limit = 50): Collection
                {
                    return $this->inner->recentFor($minerId, $limit);
                }

                public function record(int $minerId, int $userId, string $oldPoolUrl, string $newPoolUrl, ?string $ipAddress): void
                {
                    throw new RuntimeException('audit failed');
                }
            };
        });
        $this->app->forgetInstance(PoolChangeRepository::class);

        $this->actingAs($owner)
            ->patch(route('miners.pool.update', $miner), [
                'pool_url' => 'stratum+ssl://new.pool.example:4444',
            ])
            ->assertStatus(500);

        $this->assertSame('stratum+tcp://old.pool.example:3333', $miner->fresh()->pool_url);
        $this->assertDatabaseCount('pool_changes', 0);
    }

    public function test_another_user_cannot_change_the_pool_url(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create([
            'pool_url' => 'stratum+tcp://old.pool.example:3333',
        ]);

        $this->actingAs($other)
            ->patch(route('miners.pool.update', $miner), [
                'pool_url' => 'stratum+tcp://evil.pool.example:3333',
            ])
            ->assertNotFound();

        $this->assertSame('stratum+tcp://old.pool.example:3333', $miner->fresh()->pool_url);
        $this->assertDatabaseCount('pool_changes', 0);
    }

    public function test_http_pool_url_is_rejected(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create([
            'pool_url' => 'stratum+tcp://old.pool.example:3333',
        ]);

        $this->actingAs($owner)
            ->from(route('miners.show', $miner))
            ->patch(route('miners.pool.update', $miner), [
                'pool_url' => 'http://pool.example.com:3333',
            ])
            ->assertRedirect(route('miners.show', $miner))
            ->assertSessionHasErrors([
                'pool_url' => 'The pool url must be a stratum+tcp:// or stratum+ssl:// URL with a host and port, e.g. stratum+tcp://pool.example.com:3333.',
            ]);

        $this->assertSame('stratum+tcp://old.pool.example:3333', $miner->fresh()->pool_url);
        $this->assertDatabaseCount('pool_changes', 0);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $miner = Miner::factory()->create();

        $this->patch(route('miners.pool.update', $miner), [
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('pool_changes', 0);
    }

    public function test_pool_updates_return_429_after_ten_per_minute(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create([
            'pool_url' => 'stratum+tcp://old.pool.example:3333',
        ]);

        for ($port = 3400; $port < 3410; $port++) {
            $this->actingAs($owner)
                ->patch(route('miners.pool.update', $miner), [
                    'pool_url' => "stratum+tcp://pool.example.com:{$port}",
                ])
                ->assertRedirect(route('miners.show', $miner));
        }

        $this->actingAs($owner)
            ->patch(route('miners.pool.update', $miner), [
                'pool_url' => 'stratum+tcp://pool.example.com:3410',
            ])
            ->assertTooManyRequests();

        $this->assertDatabaseCount('pool_changes', 10);
        $this->assertSame('stratum+tcp://pool.example.com:3409', $miner->fresh()->pool_url);
    }

    public function test_audit_rows_cannot_be_changed_or_deleted(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create();
        $change = $miner->poolChanges()->create([
            'user_id' => $owner->id,
            'old_pool_url' => 'stratum+tcp://old.pool.example:3333',
            'new_pool_url' => 'stratum+tcp://new.pool.example:3333',
            'ip_address' => '203.0.113.10',
        ]);

        try {
            $change->update(['new_pool_url' => 'stratum+tcp://rewritten.example:3333']);
            $this->fail('An audit row was updated.');
        } catch (LogicException) {
            $this->assertSame('stratum+tcp://new.pool.example:3333', $change->fresh()->new_pool_url);
        }

        try {
            $change->delete();
            $this->fail('An audit row was deleted.');
        } catch (LogicException) {
            $this->assertModelExists($change);
        }

        try {
            DB::table('pool_changes')->where('id', $change->id)->update([
                'new_pool_url' => 'stratum+tcp://rewritten.example:3333',
            ]);
            $this->fail('A direct update of an audit row was stored.');
        } catch (QueryException) {
            $this->assertSame('stratum+tcp://new.pool.example:3333', $change->fresh()->new_pool_url);
        }

        try {
            DB::table('pool_changes')->where('id', $change->id)->delete();
            $this->fail('A direct delete of an audit row was stored.');
        } catch (QueryException) {
            $this->assertModelExists($change);
        }
    }
}
