<?php

declare(strict_types=1);

namespace Tilttek\Heraldry\Svg;

/**
 * How the tinctures of a coat are told apart in its drawing.
 */
enum Style: string
{
    /** Each metal and colour in its colour of the palette. */
    case Colours = 'colours';

    /**
     * Each metal and colour in its pattern of lines or dots, in one ink on white, as engravers have done since the
     * seventeenth century: for a print in black and white, or a reader who does not tell the colours apart.
     */
    case Hatching = 'hatching';
}
