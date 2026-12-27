<?php

declare(strict_types=1);

namespace Tilttek\Heraldry\Svg;

use Tilttek\Heraldry\Tincture;

/**
 * The hatching of the metals and colours, after the system of Silvester Petra Sancta: dots for Or, nothing for argent,
 * upright lines for gules, level lines for azure, lines falling from dexter — the viewer's left — for vert and from
 * sinister for purpure, crossed lines for sable.
 *
 * @internal
 */
final class Hatching
{
    /** The paper: argent, and the ground of every other pattern. */
    public const string GROUND = '#ffffff';

    /** By tincture value: the side of the tile, and its lines; Or has dots instead. */
    private const array LINES = [
        'gules' => [6, 'M3,0 V6'],
        'azure' => [6, 'M0,3 H6'],
        // A diagonal is drawn again past two corners of its tile, where its thickness would otherwise be cut.
        'vert' => [8, 'M0,0 L8,8 M-2,6 L2,10 M6,-2 L10,2'],
        'purpure' => [8, 'M0,8 L8,0 M-2,2 L2,-2 M6,10 L10,6'],
        'sable' => [4, 'M2,0 V4 M0,2 H4'],
    ];

    private function __construct()
    {
    }

    /**
     * The `<pattern>` of a metal or a colour; empty for argent, left plain, and for the furs, which have their own.
     *
     * @param float $scale the scale of the shape the pattern fills, undone so that its lines stay as wide and as far
     *                     apart as on the field
     */
    public static function pattern(Tincture $tincture, string $id, string $ink, float $scale = 1.0): string
    {
        if (Tincture::Or === $tincture) {
            $side = 8;
            $marks = '<path d="'.Shapes::circle(2, 2, 0.9).' '.Shapes::circle(6, 6, 0.9).'" fill="'.$ink.'"/>';
        } elseif (isset(self::LINES[$tincture->value])) {
            [$side, $lines] = self::LINES[$tincture->value];
            $marks = '<path d="'.$lines.'" fill="none" stroke="'.$ink.'" stroke-width="1"/>';
        } else {
            return '';
        }

        return '<pattern id="'.$id.'" width="'.$side.'" height="'.$side.'" patternUnits="userSpaceOnUse"'
            .(1.0 === $scale ? '' : ' patternTransform="scale('.Shapes::number(1 / $scale).')"').'>'
            .'<rect width="'.$side.'" height="'.$side.'" fill="'.self::GROUND.'"/>'.$marks.'</pattern>';
    }
}
