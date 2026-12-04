<?php

namespace Tests\Unit;

use App\Data\MinerData;
use App\Models\User;
use App\Policies\MinerPolicy;
use PHPUnit\Framework\TestCase;

class MinerPolicyTest extends TestCase
{
    public function test_only_the_owner_can_view_and_update_a_miner(): void
    {
        $owner = new User;
        $owner->id = 10;
        $other = new User;
        $other->id = 20;
        $miner = new MinerData(
            id: 1,
            userId: 10,
            name: 'Shed',
            ipAddress: '192.168.1.20',
            poolUrl: 'stratum+tcp://pool.example.com:3333',
            workerName: 'rig-1',
        );
        $policy = new MinerPolicy;

        $this->assertTrue($policy->view($owner, $miner));
        $this->assertTrue($policy->update($owner, $miner));
        $this->assertFalse($policy->view($other, $miner));
        $this->assertFalse($policy->update($other, $miner));
    }
}
