<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

/**
 * The kinds of sound a listener sets apart: the music may be too loud for one player while the effects suit them.
 */
enum Channel: string
{
    case Music = 'music';
    case Ambience = 'ambience';
    case Effects = 'effects';
}
