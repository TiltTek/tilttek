<?php

declare(strict_types=1);

namespace Tilttek\GmTips;

/**
 * When in the life of a session the game master asks for advice.
 */
enum Moment: string
{
    case Preparation = 'preparation';
    case Opening = 'opening';
    case Play = 'play';
    case Closing = 'closing';
    case Afterwards = 'afterwards';
}
