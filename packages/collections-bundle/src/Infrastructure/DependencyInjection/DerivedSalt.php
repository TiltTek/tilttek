<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Infrastructure\DependencyInjection;

use SensitiveParameter;
use Tilttek\Collections\Exception\InvalidCollection;

/**
 * The salt of a draw when the configuration gives none: a key derived from the kernel's secret by HKDF for that draw
 * alone. The site may reveal the salt of the loot, which must not give away the secret Symfony signs with.
 */
final class DerivedSalt
{
    public const string DAILY = 'tilttek_collections.daily';

    public const string LOOT = 'tilttek_collections.loot';

    private function __construct()
    {
    }

    /**
     * @param self::DAILY|self::LOOT $usage the draw, which is also the path of its options in the configuration
     *
     * @throws InvalidCollection when the secret is empty: anyone could compute the salt
     */
    public static function of(#[SensitiveParameter] string $secret, string $usage): string
    {
        if ('' === $secret) {
            throw InvalidCollection::because(\sprintf('The salt of "%s" is derived from kernel.secret, which is empty: set APP_SECRET, or give "%1$s.salt" a secret of its own.', $usage));
        }

        return sodium_bin2hex(hash_hkdf('sha256', $secret, 32, $usage));
    }
}
