<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

/**
 * Where an entry stands: registered, or waiting for a place in its division.
 */
enum Status: string
{
    case Registered = 'registered';
    case Waitlisted = 'waitlisted';
}
