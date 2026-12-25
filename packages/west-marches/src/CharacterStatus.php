<?php

declare(strict_types=1);

namespace Tilttek\WestMarches;

/**
 * Where a character of the roster stands. Only an active character goes out on an outing.
 */
enum CharacterStatus: string
{
    case Active = 'active';
    case Dead = 'dead';
    case Retired = 'retired';
}
