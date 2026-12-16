<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Unit\Infrastructure;

use Closure;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tilttek\Journal\Audience;
use Tilttek\Journal\Block;
use Tilttek\Journal\Entry;
use Tilttek\Journal\EntryState;
use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Exception\JournalConflict;
use Tilttek\Journal\Genre;
use Tilttek\Journal\Journal;
use Tilttek\Journal\Reader;
use Tilttek\JournalBundle\Infrastructure\Doctrine\DbalJournalStore;
use Tilttek\JournalBundle\Infrastructure\Doctrine\JournalTables;
use Tilttek\JournalBundle\Infrastructure\Doctrine\Rows;
use Tilttek\JournalBundle\Tests\Unit\Fixture\Database;
use Tilttek\JournalBundle\Tests\Unit\Fixture\Interleaved;
use Tilttek\JournalBundle\Tests\Unit\Fixture\Locked;
use Tilttek\PlayerKnowledge\Knowledge;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;
use Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore;

/**
 * SQLite in memory; what a server cannot hold — a lock armed on demand, a time longer than its column — is tested here.
 */
#[CoversClass(DbalJournalStore::class)]
#[CoversClass(Rows::class)]
final class DbalJournalStoreTest extends JournalStoreTestCase
{
    public function testAWriterThatMeetsALockedDatabaseIsRefusedNothingKept(): void
    {
        $locked = new Locked();
        $store = new DbalJournalStore(Database::connection($locked));
        $kept = $store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'Day one', [new Block('b1', 'One')]));

        $locked->armed = true;

        try {
            $store->save($kept->with(title: 'Day two', blocks: [new Block('b2', 'Two')]));
            self::fail('A writer that meets a locked database is refused.');
        } catch (JournalConflict) {
        }

        self::assertEquals($kept, $store->entry('e1'));
    }

    /**
     * @return iterable<string, array{Closure(DbalJournalStore): ?Entry}>
     */
    public static function reads(): iterable
    {
        yield 'an entry' => [static fn (DbalJournalStore $store): ?Entry => $store->entry('e1')];
        yield 'a journal' => [static fn (DbalJournalStore $store): ?Entry => $store->entries('c1')[0] ?? null];
        yield 'an author' => [static fn (DbalJournalStore $store): ?Entry => array_first($store->authoredBy('ana', 0))];
    }

    /**
     * @param Closure(DbalJournalStore): ?Entry $read
     */
    #[DataProvider('reads')]
    public function testAnEntryChangedBetweenItsRowAndItsBlocksIsReadAgainAtOneVersion(Closure $read): void
    {
        $interleaved = new Interleaved();
        $store = new DbalJournalStore(Database::connection($interleaved));
        $open = $store->save(new Entry('e1', 'c1', Genre::Character, 'ana', 'Diary', [new Block('b1', 'Rain.')], Audience::Everyone, 'mira'));
        $closed = $open->with(blocks: [new Block('b1', 'Rain.'), new Block('b2', 'Ana stole the key.')], audience: Audience::Author);
        $interleaved->before(static function () use ($store, $closed): void {
            $store->save($closed);
        });

        self::assertEquals($closed->with(version: 2), $read($store));
    }

    public function testAReaderOutsideTheNewAudienceSeesNothingOfAChangeMadeDuringTheRead(): void
    {
        $interleaved = new Interleaved();
        $store = new DbalJournalStore(Database::connection($interleaved));
        $journal = new Journal($store, new Knowledge(new InMemoryKnowledgeStore()));
        $journal->draft('e1', 'c1', Genre::Character, 'ana', 'Diary', 'mira');
        $journal->write('e1', 1, [new Block('b1', 'Rain.')]);
        $journal->publish('e1', 2, new DateTimeImmutable('2026-12-01T20:00:00Z'));

        $interleaved->before(static function () use ($journal): void {
            $journal->retitle('e1', 3, audience: Audience::Author);
            $journal->write('e1', 4, [new Block('b1', 'Rain.'), new Block('b2', 'Ana stole the key.')]);
        });
        $ben = new Reader('ben', new KnowledgeSnapshot('c1', false, []));

        self::assertSame([], $journal->timeline($ben));
    }

    public function testAnEntryThatChangesAtEachReadIsAConflict(): void
    {
        $interleaved = new Interleaved();
        $store = new DbalJournalStore(Database::connection($interleaved));
        $kept = $store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'Day one', [new Block('b1', 'One')]));
        $interleaved->before(static function () use ($store, &$kept): void {
            $kept = $store->save($kept->with(title: 'Day '.$kept->version));
        }, DbalJournalStore::READS);

        try {
            $store->entry('e1');
            self::fail('An entry that changes at each read is a conflict.');
        } catch (JournalConflict $journalConflict) {
            self::assertSame('The entry e1 changed each time it was read.', $journalConflict->getMessage());
        }

        self::assertSame(4, $store->entry('e1')?->version);
    }

    public function testAnEntryThatSettlesAtTheLastReadIsRead(): void
    {
        $interleaved = new Interleaved();
        $store = new DbalJournalStore(Database::connection($interleaved));
        $kept = $store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'Day one', [new Block('b1', 'One')]));
        $interleaved->before(static function () use ($store, &$kept): void {
            $kept = $store->save($kept->with(title: 'Day '.$kept->version));
        }, DbalJournalStore::READS - 1);

        self::assertSame(3, $store->entry('e1')?->version);
    }

    public function testAnEntryErasedAndKeptAgainBetweenItsRowAndItsBlocksIsReadAgain(): void
    {
        $interleaved = new Interleaved();
        $store = new DbalJournalStore(Database::connection($interleaved));
        $old = $store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'Open', [new Block('b1', 'One')]));
        $new = new Entry('e1', 'c1', Genre::Solo, 'ana', 'Closed', [new Block('b9', 'Hidden.', audience: Audience::Author)], Audience::Author);
        $interleaved->before(static function () use ($store, $old, $new): void {
            $store->delete($old);
            $store->save($new);
        });

        self::assertEquals($new->with(version: 1), $store->entry('e1'));
    }

    public function testATimeFollowedByMoreIsRefused(): void
    {
        $this->store->save(new Entry('e1', 'c1', Genre::Session, 'gm', 'Session', [], Audience::Everyone, 's1', EntryState::Published, new DateTimeImmutable('2026-12-01T20:00:00Z')));
        $this->connection->update(JournalTables::ENTRIES, ['published_at' => '2026-12-01T20:00:00.000000Zx'], ['id' => 'e1']);

        $this->expectException(InvalidJournal::class);

        $this->store->entry('e1');
    }

    public function testTheValuesOfARow(): void
    {
        self::assertSame([12, -3, 999_999_999_999_999_999], [Rows::integer(12), Rows::integer('-3'), Rows::integer('999999999999999999')]);
        self::assertSame(['text', null, 'x'], [Rows::text('text'), Rows::nullableText(null), Rows::nullableText('x')]);

        foreach (['1.5', '', ' 1', '1 ', '1234567890123456789', 'a1', "1\n"] as $value) {
            try {
                Rows::integer($value);
                self::fail(\sprintf('"%s" is not an integer.', $value));
            } catch (InvalidJournal $refused) {
                self::assertSame('A column of the journal holds an integer.', $refused->getMessage());
            }
        }

        foreach ([1.0, null] as $value) {
            try {
                Rows::integer($value);
                self::fail('Only an integer or its digits are an integer.');
            } catch (InvalidJournal) {
            }
        }

        foreach ([1, null] as $value) {
            try {
                Rows::text($value);
                self::fail('Only a string is a text.');
            } catch (InvalidJournal $refused) {
                self::assertSame('A column of the journal holds a text.', $refused->getMessage());
            }
        }

        $this->expectException(InvalidJournal::class);
        Rows::nullableText(3);
    }

    #[Override]
    protected function connection(): Connection
    {
        return Database::connection();
    }
}
