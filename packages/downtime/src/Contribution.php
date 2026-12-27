<?php

declare(strict_types=1);

namespace Tilttek\Downtime;

use Tilttek\Downtime\Exception\InvalidDowntime;
use Tilttek\Downtime\Internal\Identifier;

/**
 * The part of one character in a shared project: the days it spent on it, and whether it still works on it. The days
 * of a character who left stay in the project.
 */
final readonly class Contribution
{
    /**
     * @throws InvalidDowntime when the identifier is not one, or the days are out of their bounds
     */
    public function __construct(public string $character, public int $days = 0, public bool $active = true)
    {
        Identifier::check($character, 'a character');

        if ($days < 0 || $days > Activity::MAX_DAYS) {
            throw InvalidDowntime::because(\sprintf('A character spends 0 to %d days on a project.', Activity::MAX_DAYS));
        }
    }
}
