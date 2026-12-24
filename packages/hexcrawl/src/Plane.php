<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl;

use Tilttek\Grid\Hex\Axial;

/**
 * Plane geometry on the axial coordinates themselves: which side of a line a point lies on, and its weights in a
 * triangle, do not change when the plane is sheared, so they need no conversion to the centres of the hexagons.
 *
 * @internal
 */
final class Plane
{
    private function __construct()
    {
    }

    /**
     * The squared distance between two centres, in squared steps between neighbours.
     */
    public static function squaredSteps(Axial $a, Axial $b): int
    {
        $q = $b->q - $a->q;
        $r = $b->r - $a->r;

        return $q * $q + $q * $r + $r * $r;
    }

    /**
     * Twice the signed area of a triangle: zero when the three points are in line, and of opposite signs when the third
     * lies on one side or the other of the line through the first two.
     */
    public static function turn(Axial $a, Axial $b, Axial $c): int
    {
        return ($b->q - $a->q) * ($c->r - $a->r) - ($b->r - $a->r) * ($c->q - $a->q);
    }

    /**
     * The weights of the three corners of a triangle at a point, none negative inside or on a side; their sum is
     * positive. The corners must not be in line.
     *
     * @return array{int, int, int}
     */
    public static function weights(Axial $a, Axial $b, Axial $c, Axial $point): array
    {
        $direction = self::turn($a, $b, $c) <=> 0;

        return [
            $direction * self::turn($b, $c, $point),
            $direction * self::turn($c, $a, $point),
            $direction * self::turn($a, $b, $point),
        ];
    }
}
