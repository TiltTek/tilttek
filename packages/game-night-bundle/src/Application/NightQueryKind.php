<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application;

/**
 * Which nights a query reads.
 */
enum NightQueryKind: string
{
    /** Published, and not ended yet: the next one first. */
    case Upcoming = 'upcoming';

    /** Those a member is signed up for, waiting or not: the latest first, as all that follow. */
    case SignedUp = 'signed-up';

    /** Those a member hosts, drafts and cancelled nights included. */
    case Hosted = 'hosted';

    /** Every night. */
    case All = 'all';

    /** Those that name a member: as a host, as the leader of a table or as signed up. */
    case Naming = 'naming';
}
