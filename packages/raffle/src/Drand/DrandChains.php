<?php

declare(strict_types=1);

namespace Tilttek\Raffle\Drand;

use Tilttek\Raffle\Beacon\BeaconChain;

/**
 * The public chains of the League of Entropy, their public keys pinned, and the relays that serve them.
 *
 * A key read from the relays, by `DrandBeacon::chain()`, must hash with the chain's information to the chain's hash,
 * and be the key pinned here: relays that all lie the same way cannot swap the key of a public chain, and a proof that
 * names one of these chains with another key does not hold for `RaffleVerifier`.
 */
final class DrandChains
{
    /** The HTTP relays of the League of Entropy, each run by a different operator. */
    public const array RELAYS = ['https://api.drand.sh', 'https://api2.drand.sh', 'https://api3.drand.sh', 'https://drand.cloudflare.com'];

    /** The public key of quicknet, on G2, as its relays have given it since 2023-08-23. */
    public const string QUICKNET_PUBLIC_KEY = '83cf0f2896adee7eb8b5f01fcad3912212c437e0073e911fb90022d3e760183c8c4b450b6a0a6c3ac6a5776a2d1064510d1fec758c921cc22b0e17e63aaf4bcb5ed66304de9cf809bd274ca73bab4af5a6e9c76a4bc09e76eae8991ef5ece45a';

    /** The public key of the first network, on G1, as its relays have given it since 2020-07-22. */
    public const string MAINNET_PUBLIC_KEY = '868f005eb8e6e4ca0a47c8a77ceaa5309a47978a7c71bc5cce96366b5d7a569937c529eeda66c7293784a9402801af31';

    private function __construct()
    {
    }

    /**
     * quicknet: a round every 3 seconds since 2023-08-23, signatures on G1, each round signed alone.
     */
    public static function quicknet(): BeaconChain
    {
        return new BeaconChain('52db9ba70e0cc0f6eaf7803dd07447a1f5477735fd3f661792ba94600c84e971', 1692803367, 3, DrandScheme::BlsUnchainedG1Rfc9380->value, self::QUICKNET_PUBLIC_KEY);
    }

    /**
     * The first network: a round every 30 seconds since 2020-07-22, signatures on G2, each round chained to the one
     * before.
     */
    public static function mainnet(): BeaconChain
    {
        return new BeaconChain('8990e7a9aaed2ffed73dbd7092123d6f289930540d7651336225dc172e51b2ce', 1595431050, 30, DrandScheme::PedersenBlsChained->value, self::MAINNET_PUBLIC_KEY);
    }

    /**
     * The chains whose keys are pinned: those `RaffleVerifier` trusts by default.
     *
     * @return non-empty-list<BeaconChain>
     */
    public static function pinned(): array
    {
        return [self::quicknet(), self::mainnet()];
    }

    /**
     * The hash of a drand chain, as drand computes it from the chain's information: the SHA-256 of the period on 4
     * big-endian bytes, the genesis on 8, the public key, the hash of the group, and the beacon's identifier unless it
     * is empty or `default`.
     *
     * @param string $publicKey the public key, in hexadecimal
     * @param string $groupHash the hash of the group of nodes, in hexadecimal
     */
    public static function hash(int $period, int $genesis, string $publicKey, string $groupHash, string $beaconId): string
    {
        $id = 'default' === $beaconId ? '' : $beaconId;

        return hash('sha256', pack('N', $period).pack('J', $genesis).sodium_hex2bin($publicKey).sodium_hex2bin($groupHash).$id);
    }
}
