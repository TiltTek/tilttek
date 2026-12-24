<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup;

/**
 * How long a table plays: one session, or a campaign that players join for the long run. The campaign directory
 * lists the tables of the second kind.
 */
enum GameFormat: string
{
    case OneShot = 'one-shot';

    case Campaign = 'campaign';
}
