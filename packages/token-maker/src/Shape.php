<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker;

/**
 * The shape the art is cut to: a round token, or a square one that fills its squares.
 */
enum Shape: string
{
    case Circle = 'circle';
    case Square = 'square';
}
