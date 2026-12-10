<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats;

use Tilttek\CampaignStats\Exception\InvalidCampaignStats;

/**
 * @internal the checks the values of the library share
 */
final class Guard
{
    /**
     * Printable ASCII without spaces: the identifiers of the play log, the scheduler and the accounts, whatever their
     * shape — a UUID, a ULID, a number or a slug.
     */
    private const string IDENTIFIER = '/\A[\x21-\x7E]{1,128}\z/';

    /** Any text on one line: no control character, so a label never breaks the line or the terminal it is shown in. */
    private const string LABEL = '/\A[^\p{Cc}]{1,200}\z/u';

    public static function identifier(string $value, string $what): string
    {
        if (1 !== preg_match(self::IDENTIFIER, $value)) {
            throw InvalidCampaignStats::because(\sprintf('%s is 1 to 128 printable ASCII characters without spaces.', $what));
        }

        return $value;
    }

    public static function label(string $value, string $what): string
    {
        if ('' === trim($value) || 1 !== preg_match(self::LABEL, $value)) {
            throw InvalidCampaignStats::because(\sprintf('%s is 1 to 200 characters on one line, not only spaces.', $what));
        }

        return $value;
    }

    public static function between(int $value, int $min, int $max, string $what): int
    {
        if ($value < $min || $value > $max) {
            throw InvalidCampaignStats::because(\sprintf('%s is %d to %d, not %d.', $what, $min, $max, $value));
        }

        return $value;
    }
}
