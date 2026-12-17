<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Odds;

use Tilttek\LootTables\Exception\InvalidLoot;
use Tilttek\LootTables\LootBox;
use Tilttek\LootTables\LootTable;

/**
 * What a buyer is shown before buying one box or several: each table of the box once, with its objects and their
 * chances, how many times the purchase rolls it, and the chance that one of its objects comes back.
 *
 * ```php
 * $odds = BoxOdds::of($catalog->box('starter'), boxes: 3);
 * foreach ($odds->tables as $table) {
 *     printf("%s: rolled %d times, %.1f %% of a repeat\n", $table->odds->table->name, $table->draws, 100 * $table->chance);
 * }
 * ```
 *
 * A repeat is counted within a table: two tables that both give a potion are two different potions to the buyer.
 */
final readonly class BoxOdds
{
    /** The most boxes a purchase is shown for, as a register enters at most a hundred units. */
    public const int MAX_BOXES = 100;

    /**
     * @param list<TableRepeat> $tables each table once, in the order of its first roll
     */
    private function __construct(
        public LootBox $box,
        public int $boxes,
        public array $tables,
    ) {
    }

    /**
     * @param int $boxes 1 to 100
     *
     * @throws InvalidLoot
     */
    public static function of(LootBox $box, int $boxes = 1): self
    {
        if ($boxes < 1 || $boxes > self::MAX_BOXES) {
            throw InvalidLoot::because(\sprintf('The odds of a purchase are shown for 1 to %d boxes; %d are asked.', self::MAX_BOXES, $boxes));
        }

        /** @var list<array{LootTable, int}> $rolled */
        $rolled = [];

        foreach ($box->tables as $table) {
            $index = array_find_key($rolled, static fn (array $seen): bool => $seen[0] === $table);

            if (null === $index) {
                $rolled[] = [$table, 1];
            } else {
                ++$rolled[$index][1];
            }
        }

        $tables = [];

        foreach ($rolled as [$table, $times]) {
            $odds = TableOdds::of($table);
            $draws = $times * $boxes;
            $tables[] = new TableRepeat($odds, $draws, $odds->repeatChance($draws));
        }

        return new self($box, $boxes, $tables);
    }

    /**
     * The chance, from 0 to 1, that at least one table gives the same object twice, the tables rolled independently.
     */
    public function anyRepeat(): float
    {
        $none = 1.0;

        foreach ($this->tables as $table) {
            $none *= 1.0 - $table->chance;
        }

        return 1.0 - $none;
    }
}
