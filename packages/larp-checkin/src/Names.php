<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin;

use Phil\Checkin\Credential;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;

/**
 * The shapes of the names the library keeps: identifiers in printable ASCII, as `phil/checkin` keeps a credential's,
 * and faction names written into an entry rule, which hold neither a quote nor a backslash; and the keys of its stored forms.
 *
 * @internal
 */
final class Names
{
    /** The longest faction name. */
    public const int MAX_FACTION_LENGTH = 40;

    private const string FACTION_PATTERN = '/^[\p{L}\p{N}](?:[\p{L}\p{N} ._\'-]{0,38}[\p{L}\p{N}])?$/Du';

    private function __construct()
    {
    }

    /**
     * Whether a stored map holds these keys and no other, in any order: a JSON column gives them back in its own.
     *
     * @param list<string> $keys
     * @param array<mixed> $stored
     */
    public static function areKeysOf(array $keys, array $stored): bool
    {
        return \count($keys) === \count($stored) && [] === array_diff_key(array_flip($keys), $stored);
    }

    /**
     * An identifier of 1 to 128 printable ASCII characters, without spaces.
     *
     * @throws InvalidLarpCheckin when it is not one
     */
    public static function id(string $id, string $what): string
    {
        if (1 !== preg_match(Credential::ID_PATTERN, $id)) {
            throw InvalidLarpCheckin::because(\sprintf('%s is 1 to 128 printable ASCII characters without spaces.', $what));
        }

        return $id;
    }

    /**
     * A faction name of 1 to 40 letters, digits, spaces, dots, apostrophes, hyphens or underscores, beginning and
     * ending with a letter or a digit.
     *
     * @throws InvalidLarpCheckin when it is not one
     */
    public static function faction(string $faction): string
    {
        if (1 !== preg_match(self::FACTION_PATTERN, $faction)) {
            throw InvalidLarpCheckin::because(\sprintf('A faction is 1 to %d letters, digits, spaces, dots, apostrophes, hyphens or underscores, beginning and ending with a letter or a digit.', self::MAX_FACTION_LENGTH));
        }

        return $faction;
    }
}
