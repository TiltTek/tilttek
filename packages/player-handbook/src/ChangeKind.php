<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook;

/**
 * How a section changed for a player between two editions.
 */
enum ChangeKind: string
{
    /** New, or newly shown to the player. */
    case Added = 'added';

    /** Its kind, title, body or attribution changed. */
    case Revised = 'revised';

    /** Gone, or no longer shown to the player. */
    case Removed = 'removed';
}
