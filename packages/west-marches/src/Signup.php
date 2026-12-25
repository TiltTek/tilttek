<?php

declare(strict_types=1);

namespace Tilttek\WestMarches;

use DateTimeImmutable;
use Tilttek\WestMarches\Exception\InvalidWestMarches;
use Tilttek\WestMarches\Internal\Guard;

/**
 * A character in the party of an outing or on its waiting list, with the member who played it then: handing the
 * character over later leaves the history of its outings as it was.
 */
final readonly class Signup
{
    /**
     * @throws InvalidWestMarches when an identifier is out of its shape
     */
    public function __construct(
        public string $character,
        public string $player,
        public DateTimeImmutable $at,
    ) {
        Guard::identifier($character, 'a character');
        Guard::identifier($player, 'a player');
    }
}
