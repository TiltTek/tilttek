<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoom;

use DateTimeImmutable;

/**
 * A line of a game's journal: the options a multiple-choice puzzle showed the team, in the order shown, and the one the
 * team picked. Kept as given, so that the journal tells what the team saw even after the room's options change.
 */
final readonly class ChoiceMade
{
    /**
     * @param list<string> $offered
     */
    public function __construct(
        public string $puzzle,
        public array $offered,
        public string $chosen,
        public DateTimeImmutable $at,
    ) {
    }
}
