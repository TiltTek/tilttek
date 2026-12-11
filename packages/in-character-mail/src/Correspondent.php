<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail;

use Tilttek\InCharacterMail\Internal\Guard;

/**
 * A member who writes and receives letters in the campaign as the character they play: the character's identifier
 * links each letter to its sheet, and its name signs it.
 */
final readonly class Correspondent
{
    public const int MAX_CHARACTER_NAME_BYTES = 100;

    public function __construct(
        public string $campaign,
        public string $member,
        public string $character,
        public string $characterName,
    ) {
        Guard::identifier($campaign, 'a campaign');
        Guard::identifier($member, 'a member');
        Guard::identifier($character, 'a character');
        Guard::text($characterName, self::MAX_CHARACTER_NAME_BYTES, 'The name of a character');
    }
}
