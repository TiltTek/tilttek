<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Route;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;
use Tilttek\Hexcrawl\MapRows;

/**
 * What walking into each hexagon of a map costs: the rules of travel, written before a path is looked for.
 */
final readonly class CostMap
{
    /**
     * @param array<string, int|null> $costs by {@see Axial::key()}, null where nobody passes
     */
    private function __construct(private array $costs)
    {
    }

    /**
     * @param list<list<string>>    $rows  the terrains row by row, as the printed map numbers its hexagons
     * @param array<array-key, int> $costs the cost of walking into a hexagon of each terrain, 1 to
     *                                     {@see Limits::COST}; nobody passes a terrain that has none
     *
     * @throws InvalidMap when there is no row, the rows are not of the same length, the map is too large, or a cost is
     *                    out of its bounds
     */
    public static function fromTerrains(OffsetLayout $layout, array $rows, array $costs): self
    {
        foreach ($costs as $terrain => $cost) {
            Limits::check($cost, 1, Limits::COST, \sprintf('The cost of the terrain "%s"', $terrain));
        }

        return new self(array_map(static fn (string $terrain): ?int => $costs[$terrain] ?? null, MapRows::read($layout, $rows)->cells));
    }

    /**
     * The neighbours a party may walk into and what each costs, in the order of the directions.
     *
     * @return list<array{Axial, int}>
     */
    public function waysFrom(Axial $hex): array
    {
        $ways = [];
        foreach ($hex->neighbors() as $neighbor) {
            $cost = $this->costs[$neighbor->key()] ?? null;
            if (null !== $cost) {
                $ways[] = [$neighbor, $cost];
            }
        }

        return $ways;
    }

    /**
     * The cost of walking into a hexagon, null where nobody passes.
     *
     * @throws InvalidMap when the hexagon is outside the map
     */
    public function costOf(Axial $hex): ?int
    {
        if (!\array_key_exists($hex->key(), $this->costs)) {
            throw InvalidMap::because(\sprintf('The hexagon %s is outside the map.', $hex->key()));
        }

        return $this->costs[$hex->key()];
    }
}
