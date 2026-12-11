<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail;

/**
 * Where a letter stands, as only the game master knows it: its writer never learns that it was held or lost.
 */
enum LetterStatus: string
{
    /** On its way, or arrived once the campaign reaches its day. */
    case Posted = 'posted';

    /** Held by the game master, until released or lost. */
    case Intercepted = 'intercepted';

    /** Never arrives. */
    case Lost = 'lost';
}
