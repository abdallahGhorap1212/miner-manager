<?php

namespace Tests\Unit;

use App\Rules\StratumUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StratumUrlTest extends TestCase
{
    #[DataProvider('urls')]
    public function test_accepts_only_stratum_urls_with_a_host_and_port(mixed $url, bool $valid): void
    {
        $failed = false;

        (new StratumUrl)->validate('pool_url', $url, function () use (&$failed): void {
            $failed = true;
        });

        $this->assertSame($valid, ! $failed);
    }

    /**
     * @return array<string, array{0: mixed, 1: bool}>
     */
    public static function urls(): array
    {
        return [
            'tcp hostname' => ['stratum+tcp://eu.pool.example.com:3333', true],
            'ssl hostname' => ['stratum+ssl://pool.example.com:443', true],
            'uppercase scheme' => ['STRATUM+TCP://pool.example.com:3333', true],
            'ipv4' => ['stratum+tcp://203.0.113.10:3333', true],
            'ipv6' => ['stratum+tcp://[2001:db8::1]:3333', true],
            'trailing slash' => ['stratum+ssl://pool.example.com:3443/', true],
            'http' => ['http://pool.example.com:3333', false],
            'missing port' => ['stratum+tcp://pool.example.com', false],
            'port zero' => ['stratum+tcp://pool.example.com:0', false],
            'port too high' => ['stratum+tcp://pool.example.com:65536', false],
            'localhost' => ['stratum+tcp://localhost:3333', false],
            'userinfo' => ['stratum+tcp://worker:secret@pool.example.com:3333', false],
            'path' => ['stratum+tcp://pool.example.com:3333/worker', false],
            'empty' => ['', false],
            'not a string' => [['stratum+tcp://pool.example.com:3333'], false],
        ];
    }
}
