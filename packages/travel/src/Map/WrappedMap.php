<?php

declare(strict_types=1);

namespace Tilttek\Travel\Map;

use Tilttek\Travel\Exception\InvalidTravel;
use Tilttek\Travel\Guard;

/**
 * The planisphere of a round world, whose east edge is its west edge: sailing off one side comes back by the other.
 * The map stays flat: its distances are not corrected for the curve of the world.
 */
final readonly class WrappedMap
{
    public int $west;

    public int $east;

    public int $width;

    /**
     * @param int $west the metres east of the origin of the west edge
     * @param int $east those of the east edge, 1 to 40 000 000 metres further
     */
    public function __construct(int $west, int $east)
    {
        $this->west = Guard::between($west, -MapPoint::MAX_METRES, MapPoint::MAX_METRES, 'The west edge of a map');
        $this->east = Guard::between($east, -MapPoint::MAX_METRES, MapPoint::MAX_METRES, 'The east edge of a map');

        if ($east <= $west || $east - $west > MapPoint::MAX_METRES) {
            throw InvalidTravel::because(\sprintf('The east edge of a map is 1 to %d metres east of its west edge, not %d.', MapPoint::MAX_METRES, $east - $west));
        }

        $this->width = $east - $west;
    }

    /**
     * The point as this map shows it, brought back by the other side when it is off an edge. The two edges are one
     * place, shown on the west.
     */
    public function place(MapPoint $point): MapPoint
    {
        $fromWest = ($point->east - $this->west) % $this->width;

        return new MapPoint($this->west + ($fromWest + $this->width) % $this->width, $point->north);
    }

    /**
     * The shortest straight way between two places, over the edge when that is shorter: one distance to travel, and
     * one or two strokes to draw.
     *
     * @throws InvalidTravel when both points are the same place
     */
    public function crossing(MapPoint $from, MapPoint $to): Crossing
    {
        $from = $this->place($from);
        $to = $this->place($to);

        if ($from->equals($to)) {
            throw InvalidTravel::because('A crossing joins two different places.');
        }

        $eastward = $to->east - $from->east;
        $northward = $to->north - $from->north;

        if (2 * abs($eastward) <= $this->width) {
            return new Crossing($from->metresTo($to), [new Stroke($from, $to)]);
        }

        // Over the edge: the way leaves by one side and comes back by the other.
        [$leaves, $enters, $eastward] = $eastward < 0
            ? [$this->east, $this->west, $eastward + $this->width]
            : [$this->west, $this->east, $eastward - $this->width];
        $north = $from->north + (int) round($northward * ($leaves - $from->east) / $eastward);

        // From or to the edge itself, one of the two strokes would be a dot.
        $strokes = array_filter(
            [
                new Stroke($from, new MapPoint($leaves, $north)),
                new Stroke(new MapPoint($enters, $north), $to),
            ],
            static fn (Stroke $stroke): bool => $stroke->from->east !== $stroke->to->east,
        );

        return new Crossing((int) round(sqrt($eastward ** 2 + $northward ** 2)), array_values($strokes));
    }
}
