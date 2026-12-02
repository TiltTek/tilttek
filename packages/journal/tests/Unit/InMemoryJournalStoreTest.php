<?php

declare(strict_types=1);

namespace Tilttek\Journal\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Journal\Entry;
use Tilttek\Journal\Exception\JournalConflict;
use Tilttek\Journal\Genre;
use Tilttek\Journal\Store\InMemoryJournalStore;

#[CoversClass(InMemoryJournalStore::class)]
#[CoversClass(JournalConflict::class)]
final class InMemoryJournalStoreTest extends TestCase
{
    public function testAnEntryIsKeptAtTheNextVersion(): void
    {
        $store = new InMemoryJournalStore();

        $kept = $store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'One'));

        self::assertSame(1, $kept->version);
        self::assertSame($kept, $store->entry('e1'));
        self::assertSame(2, $store->save($kept)->version);
        self::assertNull($store->entry('e2'));
    }

    public function testEntriesAreListedAndCountedByJournal(): void
    {
        $store = new InMemoryJournalStore();
        $store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'One'));
        $store->save(new Entry('e2', 'c2', Genre::Solo, 'ana', 'Two'));
        $store->save(new Entry('e3', 'c1', Genre::Solo, 'ana', 'Three'));

        self::assertSame(['e1', 'e3'], array_map(static fn (Entry $entry): string => $entry->id, $store->entries('c1')));
        self::assertSame(2, $store->countEntries('c1'));
        self::assertSame(0, $store->countEntries('c9'));
    }

    public function testANewEntryOfAnIdentifierHeldIsAConflict(): void
    {
        $store = new InMemoryJournalStore();
        $store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'One'));

        $this->expectException(JournalConflict::class);
        $store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'Again'));
    }

    public function testAnEntryAtAnotherVersionIsAConflict(): void
    {
        $store = new InMemoryJournalStore();

        $this->expectException(JournalConflict::class);
        $store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'One', version: 1));
    }

    public function testAnEntryMovedToAnotherJournalIsAConflict(): void
    {
        $store = new InMemoryJournalStore();
        $kept = $store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'One'));

        $this->expectException(JournalConflict::class);
        $store->save(new Entry('e1', 'c2', Genre::Solo, 'ana', 'One', version: $kept->version));
    }

    public function testAnEntryIsErasedAtItsVersion(): void
    {
        $store = new InMemoryJournalStore();
        $kept = $store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'One'));

        $store->delete($kept);

        self::assertNull($store->entry('e1'));
    }

    public function testErasingAnOldVersionIsAConflict(): void
    {
        $store = new InMemoryJournalStore();
        $kept = $store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'One'));
        $store->save($kept);

        $this->expectException(JournalConflict::class);
        $store->delete($kept);
    }

    public function testErasingAnEntryNotKeptIsAConflict(): void
    {
        $this->expectException(JournalConflict::class);
        new InMemoryJournalStore()->delete(new Entry('e1', 'c1', Genre::Solo, 'ana', 'One'));
    }
}
