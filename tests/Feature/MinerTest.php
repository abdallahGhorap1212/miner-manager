<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MinerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_add_a_miner(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('miners.store'), [
                'name' => 'Shed 1',
                'ip_address' => '192.168.1.20',
                'pool_url' => 'stratum+tcp://eu.pool.example:3333',
                'worker_name' => 'shed.1',
            ])
            ->assertRedirect();

        $miner = Miner::query()->where('user_id', $user->id)->first();

        $this->assertNotNull($miner);
        $this->assertSame('Shed 1', $miner->name);
        $this->assertSame('192.168.1.20', $miner->ip_address);
        $this->assertSame('stratum+tcp://eu.pool.example:3333', $miner->pool_url);
        $this->assertSame('shed.1', $miner->worker_name);
    }

    public function test_a_posted_user_id_does_not_assign_the_miner_to_someone_else(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)
            ->post(route('miners.store'), [
                'name' => 'Shed 1',
                'ip_address' => '192.168.1.20',
                'pool_url' => 'stratum+tcp://eu.pool.example:3333',
                'worker_name' => 'shed.1',
                'user_id' => $other->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('miners', [
            'name' => 'Shed 1',
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseMissing('miners', [
            'name' => 'Shed 1',
            'user_id' => $other->id,
        ]);
    }

    public function test_an_empty_miner_form_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('miners.create'))
            ->post(route('miners.store'), [])
            ->assertRedirect(route('miners.create'))
            ->assertSessionHasErrors([
                'name' => 'The name field is required.',
                'ip_address' => 'The ip address field is required.',
                'pool_url' => 'The pool url field is required.',
                'worker_name' => 'The worker name field is required.',
            ]);

        $this->assertDatabaseCount('miners', 0);
    }

    public function test_an_invalid_ip_address_and_worker_name_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('miners.create'))
            ->post(route('miners.store'), [
                'name' => 'Shed 1',
                'ip_address' => 'not-an-ip',
                'pool_url' => 'stratum+tcp://eu.pool.example:3333',
                'worker_name' => 'bad worker',
            ])
            ->assertRedirect(route('miners.create'))
            ->assertSessionHasErrors([
                'ip_address' => 'The ip address field must be a valid IP address.',
                'worker_name' => 'The worker name field format is invalid.',
            ]);

        $this->assertDatabaseCount('miners', 0);
    }

    public function test_the_miner_list_shows_only_the_authenticated_users_miners(): void
    {
        $user = User::factory()->create();
        Miner::factory()->for($user)->create(['name' => 'My rig']);
        Miner::factory()->create(['name' => 'Their rig']);

        $this->actingAs($user)
            ->get(route('miners.index'))
            ->assertOk()
            ->assertSee('My rig')
            ->assertDontSee('Their rig');
    }

    public function test_another_user_cannot_view_a_miner(): void
    {
        $miner = Miner::factory()->create(['name' => 'Private rig']);

        $this->actingAs(User::factory()->create())
            ->get(route('miners.show', $miner))
            ->assertNotFound();
    }

    public function test_miner_name_is_escaped(): void
    {
        $user = User::factory()->create();
        $miner = Miner::factory()->for($user)->create([
            'name' => "<script>alert('xss')</script>",
        ]);

        $this->actingAs($user)
            ->get(route('miners.show', $miner))
            ->assertOk()
            ->assertSee("<script>alert('xss')</script>")
            ->assertDontSee("<script>alert('xss')</script>", false);
    }
}
