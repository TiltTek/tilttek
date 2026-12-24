<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Island;

use Tilttek\Grid\Hex\Axial;

/**
 * An island: its hexagons, where to write its name, its coast and the shores of its lakes.
 */
final readonly class Island
{
    /**
     * The hexagon farthest from the coast, on the land even when the island is a crescent; the first row by row when
     * several are as far.
     */
    public Axial $anchor;

    /**
     * The steps from the anchor to the nearest hexagon off the island — sea, lake or outside of the map. The
     * application checks that the name fits in it.
     */
    public int $room;

    /**
     * @var array<string, true> by {@see Axial::key()}
     */
    private array $land;

    /**
     * @internal {@see Islands::of()} makes them
     *
     * @param non-empty-list<Axial> $hexes row by row
     */
    public function __construct(public array $hexes)
    {
        $this->land = array_fill_keys(array_map(static fn (Axial $hex): string => $hex->key(), $hexes), true);

        $stepsByKey = $this->stepsFromTheCoast();
        $steps = array_map(static fn (Axial $hex): int => $stepsByKey[$hex->key()], $hexes);
        $this->room = max($steps);
        $this->anchor = $hexes[array_keys($steps, $this->room, true)[0]];
    }

    /**
     * The coasts: one, or one for each part of an island joined across corners.
     *
     * @return list<Outline>
     */
    public function outlines(): array
    {
        return $this->contours(6);
    }

    /**
     * The shores of the lakes. A bay open on the side of the map is not a lake, and an island in a lake is another
     * island, which leaves the shore of the lake as it is.
     *
     * @return list<Outline>
     */
    public function lakes(): array
    {
        return $this->contours(-6);
    }

    /**
     * @return array<string, int> by {@see Axial::key()}
     */
    private function stepsFromTheCoast(): array
    {
        $steps = [];
        $line = array_filter($this->hexes, fn (Axial $hex): bool => array_any($hex->neighbors(), fn (Axial $next): bool => !$this->isLand($next)));
        for ($step = 1; [] !== $line; ++$step) {
            $inland = [];
            foreach ($line as $hex) {
                $steps[$hex->key()] = $step;
                foreach ($hex->neighbors() as $next) {
                    $inland[$next->key()] = $next;
                }
            }

            $line = array_filter($inland, fn (Axial $hex): bool => $this->isLand($hex) && !isset($steps[$hex->key()]));
        }

        return $steps;
    }

    /**
     * The closed lines that turn by so many sixths in all: a line walked with the water on its right turns once round
     * the island, six sixths, along a coast, and once the other way along a lake.
     *
     * @return list<Outline>
     */
    private function contours(int $sixthTurns): array
    {
        $contours = [];
        $walked = [];
        foreach ($this->hexes as $start) {
            foreach ($start->neighbors() as $direction => $across) {
                if (isset($walked[$start->key()][$direction]) || $this->isLand($across)) {
                    continue;
                }

                $sides = [];
                $turns = 0;
                $hex = $start;
                while (!isset($walked[$hex->key()][$direction])) {
                    $side = new CoastSide($hex, $direction);
                    $walked[$hex->key()][$direction] = $side;
                    $sides[] = $side;

                    // The next side starts at the corner between this direction and the next one.
                    $ahead = $hex->neighbor($direction + 1);
                    if ($this->isLand($ahead)) {
                        $hex = $ahead;
                        $direction = ($direction + 5) % 6;
                        --$turns;
                    } else {
                        $direction = ($direction + 1) % 6;
                        ++$turns;
                    }
                }

                if ($turns === $sixthTurns) {
                    $contours[] = new Outline($sides);
                }
            }
        }

        return $contours;
    }

    private function isLand(Axial $hex): bool
    {
        return isset($this->land[$hex->key()]);
    }
}
