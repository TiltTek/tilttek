<?php

declare(strict_types=1);

namespace Tilttek\Raffle\Tests\Unit\Fixture;

use Tilttek\Raffle\Beacon\BeaconChain;
use Tilttek\Raffle\Drand\DrandChains;

/**
 * The information of drand chains as relays give it: that of quicknet and of the first network, read from
 * api.drand.sh on 2026-12-05, and that of chains of tests with quicknet's schedule and scheme, a key of one repeated
 * byte and the hash drand computes for them.
 */
final class DrandInfo
{
    public const string QUICKNET_GROUP = 'f477d5c89f21a17c863a7f937c6a6d15859414d2be09cd448d4279af331c5d3e';

    public const string MAINNET_GROUP = '176f93498eac9ca337150b46d21dd58673ea4e3581185f869672e59fa4cb390a';

    private const string TESTS_GROUP = 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee';

    /**
     * quicknet's information, each change replacing a field, or removing it when `null`.
     *
     * @param array<string, mixed> $changes
     */
    public static function quicknet(array $changes = []): string
    {
        return self::json([
            'public_key' => DrandChains::QUICKNET_PUBLIC_KEY,
            'period' => 3,
            'genesis_time' => 1692803367,
            'hash' => DrandChains::quicknet()->hash,
            'groupHash' => self::QUICKNET_GROUP,
            'schemeID' => 'bls-unchained-g1-rfc9380',
            'metadata' => ['beaconID' => 'quicknet'],
        ], $changes);
    }

    /**
     * @param array<string, mixed> $changes
     */
    public static function mainnet(array $changes = []): string
    {
        return self::json([
            'public_key' => DrandChains::MAINNET_PUBLIC_KEY,
            'period' => 30,
            'genesis_time' => 1595431050,
            'hash' => DrandChains::mainnet()->hash,
            'groupHash' => self::MAINNET_GROUP,
            'schemeID' => 'pedersen-bls-chained',
            'metadata' => ['beaconID' => 'default'],
        ], $changes);
    }

    /**
     * A chain of tests whose key is the byte repeated, no key pinned.
     */
    public static function chainOf(string $byte): BeaconChain
    {
        return new BeaconChain(self::hashOf($byte), 1692803367, 3, 'bls-unchained-g1-rfc9380');
    }

    /**
     * The information of the chain of tests whose key is the byte repeated.
     *
     * @param array<string, mixed> $changes
     */
    public static function of(string $byte, array $changes = []): string
    {
        return self::json([
            'public_key' => str_repeat($byte, 96),
            'period' => 3,
            'genesis_time' => 1692803367,
            'hash' => self::hashOf($byte),
            'groupHash' => self::TESTS_GROUP,
            'schemeID' => 'bls-unchained-g1-rfc9380',
            'metadata' => ['beaconID' => 'tests'],
        ], $changes);
    }

    private static function hashOf(string $byte): string
    {
        return DrandChains::hash(3, 1692803367, str_repeat($byte, 96), self::TESTS_GROUP, 'tests');
    }

    /**
     * @param array<string, mixed> $info
     * @param array<string, mixed> $changes
     */
    private static function json(array $info, array $changes): string
    {
        foreach ($changes as $field => $value) {
            if (null === $value) {
                unset($info[$field]);
            } else {
                $info[$field] = $value;
            }
        }

        return json_encode($info, \JSON_THROW_ON_ERROR);
    }
}
