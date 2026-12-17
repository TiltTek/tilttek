<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Tier;

use Tilttek\LootTables\Exception\InvalidLoot;
use Tilttek\LootTables\LootTable;

/**
 * Bonus rolls that raise the tier of a table read as a ladder — its entries ordered from the lowest tier on face 1 to
 * the highest on the last face —: after the table's own roll, each bonus die that shows `succeedsFrom` or more raises
 * the face by one, never past the last.
 *
 * ```php
 * $bonus = new BonusRolls(count: 2, sides: 6, succeedsFrom: 5); // two d6, each raising a tier on 5 or 6
 * $climb = $bonus->climb($table, face: 3, bonusFaces: [6, 2]);  // from face 3 to face 4, one success
 * $bonus->odds($table);                                         // the chance of each final face, before rolling
 * ```
 */
final readonly class BonusRolls
{
    /** The most bonus rolls. */
    public const int MAX_COUNT = 20;

    /**
     * @param int $count        0 to 20 bonus rolls
     * @param int $sides        2 to 1000, the sides of the bonus die
     * @param int $succeedsFrom 1 to the sides: the lowest face that succeeds; 1 is a bonus always won
     *
     * @throws InvalidLoot
     */
    public function __construct(
        public int $count,
        public int $sides,
        public int $succeedsFrom,
    ) {
        if ($count < 0 || $count > self::MAX_COUNT) {
            throw InvalidLoot::because(\sprintf('A table takes 0 to %d bonus rolls; %d are given.', self::MAX_COUNT, $count));
        }

        if ($sides < LootTable::MIN_ENTRIES || $sides > LootTable::MAX_ENTRIES) {
            throw InvalidLoot::because(\sprintf('A bonus die has %d to %d sides; %d are given.', LootTable::MIN_ENTRIES, LootTable::MAX_ENTRIES, $sides));
        }

        if ($succeedsFrom < 1 || $succeedsFrom > $sides) {
            throw InvalidLoot::because(\sprintf('A bonus roll of a d%d succeeds from a face of 1 to %d; %d is given.', $sides, $sides, $succeedsFrom));
        }
    }

    /**
     * Whether a bonus die showing this face raises the tier.
     */
    public function succeeds(int $face): bool
    {
        return $face >= $this->succeedsFrom;
    }

    /**
     * The chance, from 0 to 1, that one bonus roll succeeds.
     */
    public function successChance(): float
    {
        return ($this->sides - $this->succeedsFrom + 1) / $this->sides;
    }

    /**
     * The tier a roll of the table reaches with the bonus dice as they fell: the first tier and the bonuses are kept
     * apart, so that a game master sees what the table gave and what the bonuses added.
     *
     * @param int       $face       the face the table's own die showed
     * @param list<int> $bonusFaces one face per bonus roll, in the order they were rolled
     *
     * @throws InvalidLoot
     */
    public function climb(LootTable $table, int $face, array $bonusFaces): TierClimb
    {
        $table->entry($face);

        if (\count($bonusFaces) !== $this->count) {
            throw InvalidLoot::because(\sprintf('%d bonus rolls are made; %d faces are given.', $this->count, \count($bonusFaces)));
        }

        $successes = 0;

        foreach ($bonusFaces as $bonusFace) {
            if ($bonusFace < 1 || $bonusFace > $this->sides) {
                throw InvalidLoot::because(\sprintf('A bonus die is a d%d; %d is not one of its faces.', $this->sides, $bonusFace));
            }

            if ($this->succeeds($bonusFace)) {
                ++$successes;
            }
        }

        return new TierClimb($table, $face, $bonusFaces, $successes, min($table->sides(), $face + $successes));
    }

    /**
     * The chance of each final face before anything is rolled, the table's own die fair: from face 1 to the last, each
     * from 0 to 1. The last face gathers every climb that would have gone past it.
     *
     * @return list<float>
     */
    public function odds(LootTable $table): array
    {
        $sides = $table->sides();
        $success = $this->successChance();
        $bySuccesses = [];

        for ($successes = 0; $successes <= $this->count; ++$successes) {
            $bySuccesses[$successes] = $this->choose($this->count, $successes) * $success ** $successes * (1.0 - $success) ** ($this->count - $successes);
        }

        $odds = [];

        for ($face = 1; $face <= $sides; ++$face) {
            $chance = 0.0;

            foreach ($bySuccesses as $successes => $ofSuccesses) {
                // Below the last face, one first face reaches it; the last face is reached from every face that many
                // successes would carry past it.
                $from = $face < $sides ? ($successes < $face ? 1 : 0) : min($sides, $successes + 1);
                $chance += $ofSuccesses * $from / $sides;
            }

            $odds[] = $chance;
        }

        return $odds;
    }

    private function choose(int $n, int $k): float
    {
        $ways = 1.0;

        for ($i = 1; $i <= $k; ++$i) {
            $ways = $ways * ($n - $k + $i) / $i;
        }

        return $ways;
    }
}
