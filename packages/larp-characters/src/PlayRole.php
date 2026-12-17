<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * What a person was at a game of their LARP résumé.
 */
enum PlayRole: string
{
    case Player = 'player';

    /** A non-player character, played for the organisers. */
    case NonPlayer = 'non-player';

    case Organiser = 'organiser';
}
