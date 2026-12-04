<?php

namespace Tests\Feature;

use App\Http\Resources\MinerResource;
use App\Http\Resources\PoolChangeResource;
use App\Http\Resources\ProfileResource;
use App\Http\Resources\UserResource;
use App\Models\Miner;
use App\Models\PoolChange;
use App\Models\User;
use Tests\TestCase;

class ResourceWhitelistTest extends TestCase
{
    public function test_resources_expose_an_allowlist_and_drop_secret_columns(): void
    {
        $miner = new Miner;
        $miner->setRawAttributes([
            'id' => 5,
            'user_id' => 9,
            'name' => 'Shed',
            'ip_address' => '10.0.0.8',
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
            'worker_name' => 'rig-1',
            'api_token' => 'should-not-leak',
        ]);

        $minerPayload = MinerResource::make($miner)->resolve();

        $this->assertSame(
            ['id', 'user_id', 'name', 'ip_address', 'pool_url', 'worker_name'],
            array_keys($minerPayload),
        );
        $this->assertArrayNotHasKey('api_token', $minerPayload);

        $user = new User;
        $user->setRawAttributes([
            'id' => 9,
            'name' => 'Ada',
            'email' => 'ada@example.com',
            'password' => 'hashed-password',
            'remember_token' => 'remember-token',
            'two_factor_secret' => 'cipher-secret',
            'two_factor_recovery_codes' => 'cipher-codes',
            'avatar_path' => 'avatars/private.webp',
        ]);

        $userPayload = UserResource::make($user)->resolve();

        $this->assertSame(['id', 'name', 'email', 'has_avatar'], array_keys($userPayload));
        $this->assertTrue($userPayload['has_avatar']);
        $this->assertSecretsStayOffThePayload($userPayload);

        $profilePayload = (new ProfileResource($user, false))->resolve();

        $this->assertSecretsStayOffThePayload($profilePayload);
        $this->assertNull($profilePayload['pending_two_factor_secret']);
        $this->assertSame([], $profilePayload['recovery_codes']);
        $this->assertFalse($profilePayload['two_factor_enabled']);

        $change = new PoolChange;
        $change->setRawAttributes([
            'id' => 3,
            'miner_id' => 5,
            'user_id' => 9,
            'old_pool_url' => 'stratum+tcp://old.example:3333',
            'new_pool_url' => 'stratum+ssl://new.example:4444',
            'ip_address' => '203.0.113.10',
            'created_at' => '2026-12-04 12:08:00',
        ]);
        $change->setRelation('user', $user);

        $changePayload = PoolChangeResource::make($change)->resolve();

        $this->assertSame(
            ['actor_name', 'changed_at', 'ip_address', 'old_pool_url', 'new_pool_url'],
            array_keys($changePayload),
        );
        $this->assertSame('Ada', $changePayload['actor_name']);
        $this->assertArrayNotHasKey('user', $changePayload);
        $this->assertArrayNotHasKey('email', $changePayload);
        $this->assertArrayNotHasKey('password', $changePayload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assertSecretsStayOffThePayload(array $payload): void
    {
        foreach ([
            'password',
            'remember_token',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'avatar_path',
        ] as $secret) {
            $this->assertArrayNotHasKey($secret, $payload);
        }
    }
}
