<?php

declare(strict_types=1);

namespace Tilttek\TablePresence;

/**
 * What a member says of themselves while connected: here, away from the screen, or on a break with an expected return.
 * The member chooses it; the library never guesses it from silence.
 */
enum Availability: string
{
    case Here = 'here';
    case Away = 'away';
    case OnBreak = 'on-break';
}
