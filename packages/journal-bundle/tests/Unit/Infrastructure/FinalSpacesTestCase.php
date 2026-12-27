<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\TestCase;
use Tilttek\Journal\Audience;
use Tilttek\Journal\Block;
use Tilttek\Journal\Entry;
use Tilttek\Journal\EntryState;
use Tilttek\Journal\Genre;
use Tilttek\JournalBundle\Infrastructure\Doctrine\DbalJournalStore;

/**
 * Two identifiers that differ by final spaces only, on a database that ignores them: neither reads, replaces nor erases
 * what is the other's.
 */
abstract class FinalSpacesTestCase extends TestCase
{
    protected Connection $connection;

    /**
     * A connection to the tables of the bundle, empty.
     */
    abstract protected function connection(): Connection;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = $this->connection();
    }

    public function testTheEntriesOfAnAuthorAreNeverThoseOfAnother(): void
    {
        $store = new DbalJournalStore($this->connection);
        $secret = $store->save(new Entry('e1', 'c1', Genre::Character, 'member:ann', 'Diary', [new Block('b1', 'Rain.')], Audience::Author, 'mira'));
        $summary = $store->save(new Entry('e2', 'c1', Genre::Session, 'member:ann', 'Session', [new Block('b2', 'We met.'), new Block('b3', 'I lied.', audience: Audience::Author)], subject: 's1', state: EntryState::Published, publishedAt: new DateTimeImmutable('2026-11-12 20:00:00 UTC')));

        self::assertSame([], $store->authoredBy('member:ann ', 0));
        self::assertSame([], $store->eraseAuthor('member:ann '));
        self::assertSame([], $store->eraseAuthor('member:ann ', 'member:gone'));

        self::assertEquals([$secret, $summary], array_values($store->authoredBy('member:ann', 0)));
        self::assertSame([['entry' => 'e1', 'journal' => 'c1']], $store->eraseAuthor('member:ann', 'member:gone'));
        self::assertSame(['e2'], array_map(static fn (Entry $entry): string => $entry->id, $store->entries('c1')));
        self::assertCount(1, $store->entry('e2')->blocks ?? []);
        self::assertSame([['entry' => 'e2', 'journal' => 'c1']], $store->eraseAuthor('member:gone'));
    }
}
