<?php

declare(strict_types=1);

namespace Tilttek\PlayLog\Event;

/**
 * A member was given a seat of a play they have not confirmed, or the seat they confirmed waits again because another
 * group reads the play: the moment to ask them.
 */
final readonly class SeatPending implements PlayEvent
{
    public function __construct(public string $play, public string $game, public string $member)
    {
    }
}
