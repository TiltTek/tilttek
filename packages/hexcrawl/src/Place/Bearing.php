<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Place;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\Orientation;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;

/**
 * The hint a lookout gives: the direction of a place, never its distance or its hexagon, so that the players' sheet
 * tells nothing more.
 */
final class Bearing
{
    private function __construct()
    {
    }

    /**
     * The nearest of the eight winds from a lookout to a place, or null when the party stands on it.
     *
     * @throws InvalidMap when a place is too far from the origin
     */
    public static function from(Axial $lookout, Axial $target, Orientation $orientation): ?Compass
    {
        Limits::hex($lookout, 'a lookout');
        Limits::hex($target, 'a place');
        $q = $target->q - $lookout->q;
        $r = $target->r - $lookout->r;

        // The axis that runs along a row of points counts halves of a step, the other √3 / 2 of a step.
        [$halves, $rows] = match ($orientation) {
            Orientation::Pointy => [2 * $q + $r, $r],
            Orientation::Flat => [2 * $r + $q, $q],
        };
        $along = $halves * $halves;
        $across = 3 * $rows * $rows;

        // A diagonal wind is within 22.5° of the diagonal: tan 2θ, 2xy / (x² - y²), is then 1 or more.
        $isDiagonal = 4 * $along * $across >= ($along - $across) ** 2;
        $first = $isDiagonal || $along > $across ? $halves <=> 0 : 0;
        $second = $isDiagonal || $along < $across ? $rows <=> 0 : 0;

        return match ($orientation) {
            Orientation::Pointy => self::wind($first, $second),
            Orientation::Flat => self::wind($second, $first),
        };
    }

    private static function wind(int $east, int $south): ?Compass
    {
        return match ([$east, $south]) {
            [0, -1] => Compass::North,
            [1, -1] => Compass::NorthEast,
            [1, 0] => Compass::East,
            [1, 1] => Compass::SouthEast,
            [0, 1] => Compass::South,
            [-1, 1] => Compass::SouthWest,
            [-1, 0] => Compass::West,
            [-1, -1] => Compass::NorthWest,
            default => null,
        };
    }
}
