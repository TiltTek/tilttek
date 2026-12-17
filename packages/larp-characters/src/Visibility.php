<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * Who reads a field: the player on their own sheet, or the organisers only.
 */
enum Visibility: string
{
    /** Printed on the player's copy and on the team's. */
    case Player = 'player';

    /** Printed on the team's copy only: secrets, casting notes, what the player must not read. */
    case Team = 'team';
}
