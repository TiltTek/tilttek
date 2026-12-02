<?php

declare(strict_types=1);

namespace Tilttek\Journal\Contract;

use Tilttek\Journal\Entry;
use Tilttek\Journal\Exception\JournalConflict;

/**
 * Keeps the entries of the journals, each at a version.
 */
interface JournalStoreInterface
{
    /**
     * The entry, or null when none has the identifier.
     */
    public function entry(string $id): ?Entry;

    /**
     * The entries of the journal, in the order they were first kept.
     *
     * @return list<Entry>
     */
    public function entries(string $journal): array;

    /**
     * How many entries the journal holds.
     */
    public function countEntries(string $journal): int;

    /**
     * Keeps the entry at the next version, and returns it. An entry at version 0 is new; any other is kept only when the
     * store holds it at that version.
     *
     * @throws JournalConflict when the entry is new and the store has one of its identifier, or the store holds it at
     *                         another version or in another journal; nothing is kept
     */
    public function save(Entry $entry): Entry;

    /**
     * Erases the entry, when the store holds it at its version.
     *
     * @throws JournalConflict when the store holds it at another version, or not at all; nothing is erased
     */
    public function delete(Entry $entry): void;
}
