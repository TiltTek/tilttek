<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Odds;

use Tilttek\LootTables\Exception\InvalidLoot;
use Tilttek\LootTables\LootTable;

/**
 * The chances of a table, published before a sale: each object it gives with its faces, and the chance that the same
 * object comes back over several rolls — the birthday problem, which a buyer underestimates when the faces look fair
 * but four of six give the same potion.
 *
 * Entries of the same name are one object: that is what the buyer sees on a receipt.
 */
final readonly class TableOdds
{
    /** The most rolls of one table a chance is computed for: ten tables of a box, a hundred boxes. */
    public const int MAX_DRAWS = 1000;

    /**
     * @param list<ObjectOdds> $objects in the order of their first face
     */
    private function __construct(
        public LootTable $table,
        public array $objects,
    ) {
    }

    public static function of(LootTable $table): self
    {
        // The names in their own list: PHP turns a key such as "12" into an integer.
        $names = [];
        $faces = [];

        foreach ($table->entries as $entry) {
            if (!isset($faces[$entry->name])) {
                $names[] = $entry->name;
                $faces[$entry->name] = 0;
            }

            ++$faces[$entry->name];
        }

        $objects = [];

        foreach ($names as $name) {
            $objects[] = new ObjectOdds($name, $faces[$name], $table->sides());
        }

        return new self($table, $objects);
    }

    /**
     * The chance, from 0 to 1, that at least two of `$draws` independent rolls of the table give the same object: 0
     * for one roll, 1 once there are more rolls than objects.
     *
     * @param int $draws 1 to 1000
     *
     * @throws InvalidLoot
     */
    public function repeatChance(int $draws): float
    {
        if ($draws < 1 || $draws > self::MAX_DRAWS) {
            throw InvalidLoot::because(\sprintf('A chance of repeat is computed for 1 to %d rolls; %d are asked.', self::MAX_DRAWS, $draws));
        }

        if (1 === $draws) {
            return 0.0;
        }

        // $distinct[$j] is the chance that $j rolls give $j different objects among those counted so far: j! times the
        // elementary symmetric polynomial of their chances, built object by object so that no factorial overflows. It
        // has no entry past the objects counted: more rolls than objects always repeat.
        $distinct = [1.0];

        foreach ($this->objects as $object) {
            $chance = $object->chance();
            $next = [1.0];

            foreach ($distinct as $j => $previous) {
                $next[] = ($distinct[$j + 1] ?? 0.0) + ($j + 1) * $chance * $previous;
            }

            $distinct = $next;
        }

        return 1.0 - ($distinct[$draws] ?? 0.0);
    }
}
