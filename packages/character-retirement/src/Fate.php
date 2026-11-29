<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement;

/**
 * How a character's story ended: retired from adventure, dead, or lost — vanished, captured, its fate unknown.
 */
enum Fate: string
{
    case Retired = 'retired';
    case Died = 'died';
    case Lost = 'lost';
}
