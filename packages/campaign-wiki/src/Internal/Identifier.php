<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Internal;

use Tilttek\CampaignWiki\Exception\InvalidWiki;

/**
 * The shape of every identifier the library takes — a page, a block, a campaign, a secret, what a page appears in. An
 * identifier is stable and opaque, never a name or an address: it holds no "@", and starts with a letter, so that PHP
 * never reads it as an integer key.
 *
 * @internal
 */
final class Identifier
{
    public const int MAX_LENGTH = 128;

    private const string PLAIN = '/^[A-Za-z][A-Za-z0-9_.:-]{0,127}$/D';

    private function __construct()
    {
    }

    /**
     * @param string $what "a page", "a campaign", "a secret"
     *
     * @throws InvalidWiki when the value is not an identifier
     */
    public static function check(string $value, string $what): string
    {
        if (1 !== preg_match(self::PLAIN, $value)) {
            throw InvalidWiki::because(\sprintf('The identifier of %s is 1 to %d letters, digits, "_", ".", ":" or "-", starting with a letter.', $what, self::MAX_LENGTH));
        }

        return $value;
    }
}
