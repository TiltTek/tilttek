<?php

declare(strict_types=1);

namespace Tilttek\Journal\Store;

use Override;
use Tilttek\Journal\Contract\JournalStoreInterface;
use Tilttek\Journal\Entry;
use Tilttek\Journal\Exception\JournalConflict;

/**
 * The entries in memory, for tests: they last as long as the object.
 */
final class InMemoryJournalStore implements JournalStoreInterface
{
    /** @var array<string, Entry> by identifier, in the order first kept */
    private array $entries = [];

    #[Override]
    public function entry(string $id): ?Entry
    {
        return $this->entries[$id] ?? null;
    }

    #[Override]
    public function entries(string $journal): array
    {
        return array_values(array_filter($this->entries, static fn (Entry $entry): bool => $entry->journal === $journal));
    }

    #[Override]
    public function countEntries(string $journal): int
    {
        return \count($this->entries($journal));
    }

    #[Override]
    public function save(Entry $entry): Entry
    {
        $held = $this->entries[$entry->id] ?? null;

        if ($entry->version !== ($held->version ?? 0) || (null !== $held && $held->journal !== $entry->journal)) {
            throw JournalConflict::entry($entry->id);
        }

        return $this->entries[$entry->id] = $entry->with(version: $entry->version + 1);
    }

    #[Override]
    public function delete(Entry $entry): void
    {
        if ($entry->version !== ($this->entries[$entry->id]->version ?? null)) {
            throw JournalConflict::entry($entry->id);
        }

        unset($this->entries[$entry->id]);
    }
}
