<?php

declare(strict_types=1);

namespace Tilttek\Flashcards;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * The cards of one sitting, in the order to show them — learning cards that are due, then due reviews the most likely
 * forgotten first, then new cards in the deck's order —, and what the deck holds beyond the limits.
 *
 * @implements IteratorAggregate<int, StudyItem>
 */
final readonly class StudySession implements Countable, IteratorAggregate
{
    /**
     * @param list<StudyItem> $items  the cards to show, in order
     * @param int             $due    the cards of the deck already seen and due now, within the limits or not
     * @param int             $unseen the cards of the deck the learner has never reviewed, within the limits or not
     */
    public function __construct(
        public array $items,
        public int $due,
        public int $unseen,
    ) {
    }

    /** The first card to show, null when nothing is due. */
    public function first(): ?StudyItem
    {
        return $this->items[0] ?? null;
    }

    public function isEmpty(): bool
    {
        return [] === $this->items;
    }

    public function count(): int
    {
        return \count($this->items);
    }

    /**
     * @return Traversable<int, StudyItem>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
