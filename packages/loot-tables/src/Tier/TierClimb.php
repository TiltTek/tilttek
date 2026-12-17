<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Tier;

use Tilttek\LootTables\LootEntry;
use Tilttek\LootTables\LootTable;

/**
 * A roll of a table raised by bonus rolls: the face the table's die showed, the bonus dice, how many succeeded, and the
 * face reached, never past the last. Successes beyond the last tier are lost, and said so.
 */
final readonly class TierClimb
{
    /**
     * @param list<int> $bonusFaces
     */
    public function __construct(
        public LootTable $table,
        public int $initialFace,
        public array $bonusFaces,
        public int $successes,
        public int $finalFace,
    ) {
    }

    /**
     * The entry the table's own roll gave.
     */
    public function initial(): LootEntry
    {
        return $this->table->entry($this->initialFace);
    }

    /**
     * The entry the bonuses raised it to.
     */
    public function final(): LootEntry
    {
        return $this->table->entry($this->finalFace);
    }

    /**
     * The tiers the bonuses added.
     */
    public function raised(): int
    {
        return $this->finalFace - $this->initialFace;
    }

    /**
     * The successes that found no tier left above.
     */
    public function lost(): int
    {
        return $this->successes - $this->raised();
    }
}
