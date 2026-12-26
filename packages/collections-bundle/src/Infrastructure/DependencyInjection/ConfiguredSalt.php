<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Infrastructure\DependencyInjection;

use SensitiveParameter;
use Tilttek\Collections\Exception\InvalidCollection;

/**
 * A salt given by an environment variable, checked when a service that draws is built: its value is unknown when the
 * container is compiled.
 */
final class ConfiguredSalt
{
    public const int MIN_BYTES = 32;

    private function __construct()
    {
    }

    /**
     * @param DerivedSalt::DAILY|DerivedSalt::LOOT $usage the draw, which is also the path of its options in the configuration
     *
     * @throws InvalidCollection when the salt is empty or shorter than 32 bytes
     */
    public static function of(#[SensitiveParameter] ?string $salt, string $usage): string
    {
        $salt ??= '';

        if (\strlen($salt) < self::MIN_BYTES) {
            throw InvalidCollection::because(\sprintf('The salt of "%s" is %s: give the environment variable of "%1$s.salt" a secret of at least %d bytes.', $usage, '' === $salt ? 'empty' : 'too short', self::MIN_BYTES));
        }

        return $salt;
    }
}
