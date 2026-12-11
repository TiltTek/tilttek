<?php

declare(strict_types=1);

namespace Tilttek\Travel;

use Tilttek\Travel\Exception\InvalidTravel;

/**
 * A hazard table that remembers: a marker walks from cell to cell, one move a stage, and the cell it lands on names
 * the hazard. A storm tends to follow unsettled weather, a calm stretch to last, as on a hex flower.
 *
 * Each move is drawn from the stage's own generator, from the cell the marker stood on: the walk depends only on the
 * seed, the stage numbers and the cell it starts on, never on the pace, the route or the hazards that struck.
 */
final readonly class HazardTable
{
    public const int MAX_CELLS = 100;

    /** @var array<array-key, HazardCell> by identifier; an identifier of digits only is an integer key */
    public array $cells;

    /**
     * @param string                       $start the cell the marker stands on at a departure
     * @param array<array-key, HazardCell> $cells 1 to 100 cells, each identifier once, each move to one of them
     */
    public function __construct(public string $start, array $cells)
    {
        if ([] === $cells || \count($cells) > self::MAX_CELLS) {
            throw InvalidTravel::because(\sprintf('A hazard table holds 1 to %d cells, not %d.', self::MAX_CELLS, \count($cells)));
        }

        $byId = [];

        foreach ($cells as $cell) {
            if (isset($byId[$cell->id])) {
                throw InvalidTravel::because(\sprintf('The hazard table holds the cell "%s" twice.', $cell->id));
            }

            $byId[$cell->id] = $cell;
        }

        foreach ($byId as $cell) {
            foreach ($cell->targets as $to) {
                if (!isset($byId[$to])) {
                    throw InvalidTravel::because(\sprintf('The cell "%s" moves to "%s", which the table does not hold.', $cell->id, $to));
                }
            }
        }

        $this->cells = $byId;
        $this->cell($start);
    }

    /**
     * @throws InvalidTravel when the table holds no such cell
     */
    public function cell(string $id): HazardCell
    {
        return $this->cells[$id] ?? throw InvalidTravel::because(\sprintf('The hazard table holds no cell "%s".', $id));
    }
}
