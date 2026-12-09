<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker;

/**
 * What a span of a layout is painted with: cleared to transparent, outside the shape, or the colour of the ring.
 */
enum Paint
{
    case Clear;
    case Ring;
}
