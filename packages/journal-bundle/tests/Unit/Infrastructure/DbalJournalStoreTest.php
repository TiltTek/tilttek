<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Journal\Audience;
use Tilttek\Journal\Block;
use Tilttek\Journal\BlockKind;
use Tilttek\Journal\BlockOrigin;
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
use Tilttek\JournalBundle\Tests\Unit\Fixture\Locked;
use Tilttek\PlayerKnowledge\Knowledge;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;
use Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore;

#[CoversClass(DbalJournalStore::class)]
#[CoversClass(Rows::class)]
final class DbalJournalStoreTest extends TestCase
{
    private Connection $connection;

    private DbalJournalStore $store;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = Database::connection();
        $this->store = new DbalJournalStore($this->connection);
    }

    public function testANewEntryIsKeptAtVersionOneAndReadAsItWasGiven(): void
    {
        $entry = new Entry('e1', 'c1', Genre::Character, 'member:8', 'Mira’s night', [
            new Block('b1', 'We held [[The Mill|the mill]].'),
            new Block('b2', '2d6 = 9', BlockKind::Roll, Audience::GameMaster, 'duke-ghoul', BlockOrigin::Assembled, 'roll-12'),
            new Block('b3', 'Ask the oracle', BlockKind::Oracle, Audience::Author, null, BlockOrigin::Proposed),
        ], Audience::GameMaster, 'mira');

        $kept = $this->store->save($entry);

        self::assertSame(1, $kept->version);
        self::assertEquals($entry->with(version: 1), $kept);
        self::assertEquals($kept, $this->store->entry('e1'));
        self::assertNull($this->store->entry('e2'));
        self::assertSame(1, $this->store->countEntries('c1'));
        self::assertSame(0, $this->store->countEntries('c2'));
    }

    public function testAPublishedEntryKeepsItsTimeInUtcToTheMicrosecond(): void
    {
        $at = new DateTimeImmutable('2026-12-01 20:15:03.250000', new DateTimeZone('America/Toronto'));
        $kept = $this->store->save(new Entry('e1', 'c1', Genre::Session, 'gm', 'Session 12', [], Audience::Everyone, 's12', EntryState::Published, $at));

        $read = $this->store->entry('e1');

        self::assertNotNull($read);
        self::assertSame(EntryState::Published, $read->state);
        self::assertSame('2026-12-02T01:15:03.250000+00:00', $read->publishedAt?->format('Y-m-d\TH:i:s.uP'));
        self::assertSame('2026-12-02T01:15:03.250000Z', $this->connection->fetchOne('SELECT published_at FROM '.JournalTables::ENTRIES));
        self::assertSame($at->getTimestamp(), $kept->publishedAt?->getTimestamp());
    }

    public function testAnEntryIsUpdatedAtItsVersionItsBlocksWrittenAgain(): void
    {
        $kept = $this->store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'Day one', [new Block('b1', 'One'), new Block('b2', 'Two')]));
        $at = new DateTimeImmutable('2026-12-01T20:00:00.000001Z');

        $changed = $this->store->save($kept->with(title: 'Day two', blocks: [new Block('b3', 'Three')], audience: Audience::Author, subject: 'cave')->published($at));

        self::assertSame(2, $changed->version);
        $read = $this->held('e1');
        self::assertEquals($changed, $read);
        self::assertSame(['b3'], array_map(static fn (Block $block): string => $block->id, $read->blocks));
        self::assertSame(1, $this->rows(JournalTables::BLOCKS));
        self::assertSame(Genre::Solo, $read->genre);
        self::assertSame('ana', $read->author);

        $withdrawn = $this->store->save($changed->withdrawn());
        self::assertSame(3, $withdrawn->version);
        self::assertNull($this->held('e1')->publishedAt);
        self::assertSame(EntryState::Draft, $this->held('e1')->state);
    }

    public function testAnEntryChangedMeanwhileIsRefusedNothingKept(): void
    {
        $kept = $this->store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'Day one', [new Block('b1', 'One')]));
        $this->store->save($kept->with(title: 'Day two'));

        try {
            $this->store->save($kept->with(title: 'Day three', blocks: []));
            self::fail('An entry saved at a version the store no longer holds is refused.');
        } catch (JournalConflict) {
        }

        self::assertSame('Day two', $this->held('e1')->title);
        self::assertCount(1, $this->held('e1')->blocks);
    }

    public function testAnEntryOfAnotherJournalIsRefused(): void
    {
        $this->store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'Day one'));

        $this->expectException(JournalConflict::class);

        $this->store->save(new Entry('e1', 'c2', Genre::Solo, 'ana', 'Day one', [], Audience::Everyone, null, EntryState::Draft, null, 1));
    }

    public function testAnUnknownEntryAtAVersionIsRefused(): void
    {
        $this->expectException(JournalConflict::class);

        $this->store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'Day one', [], Audience::Everyone, null, EntryState::Draft, null, 1));
    }

    public function testASecondNewEntryOfTheSameIdentifierIsRefusedNothingKept(): void
    {
        $this->store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'Day one', [new Block('b1', 'One')]));

        try {
            $this->store->save(new Entry('e1', 'c1', Genre::Solo, 'ben', 'Mine', [new Block('b1', 'Other'), new Block('b2', 'Two')]));
            self::fail('A new entry of an identifier taken is refused.');
        } catch (JournalConflict) {
        }

        self::assertSame('ana', $this->held('e1')->author);
        self::assertSame(['One'], array_map(static fn (Block $block): string => $block->text, $this->held('e1')->blocks));
    }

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

    public function testTheEntriesOfAJournalInTheOrderTheyWereFirstKept(): void
    {
        $b = $this->store->save(new Entry('b', 'c1', Genre::Solo, 'ana', 'B', [new Block('x2', 'B2'), new Block('x1', 'B1')]));
        $this->store->save(new Entry('a', 'c2', Genre::Solo, 'ana', 'Elsewhere', [new Block('x1', 'Far')]));
        $this->store->save(new Entry('c', 'c1', Genre::Solo, 'ana', 'C'));
        $this->store->save(new Entry('a1', 'c1', Genre::Solo, 'ana', 'A', [new Block('x1', 'A1')]));
        $this->store->save($b->with(title: 'B again'));

        $entries = $this->store->entries('c1');

        self::assertSame(['b', 'c', 'a1'], array_map(static fn (Entry $entry): string => $entry->id, $entries));
        self::assertSame('B again', $entries[0]->title);
        self::assertSame(['B2', 'B1'], array_map(static fn (Block $block): string => $block->text, $entries[0]->blocks));
        self::assertSame([], $entries[1]->blocks);
        self::assertSame(['A1'], array_map(static fn (Block $block): string => $block->text, $entries[2]->blocks));
        self::assertSame([], $this->store->entries('c3'));
        self::assertSame(3, $this->store->countEntries('c1'));
    }

    public function testAnEntryIsDeletedAtItsVersionWithItsBlocks(): void
    {
        $kept = $this->store->save(new Entry('e1', 'c1', Genre::Solo, 'ana', 'Day one', [new Block('b1', 'One')]));
        $other = $this->store->save(new Entry('e2', 'c1', Genre::Solo, 'ana', 'Day two', [new Block('b1', 'Two')]));

        try {
            $this->store->delete($kept->with(version: 2));
            self::fail('An entry deleted at a version the store does not hold is refused.');
        } catch (JournalConflict) {
        }

        $this->store->delete($kept);

        self::assertNull($this->store->entry('e1'));
        self::assertEquals($other, $this->store->entry('e2'));
        self::assertSame(1, $this->rows(JournalTables::BLOCKS));

        $this->expectException(JournalConflict::class);
        $this->store->delete($kept);
    }

    public function testTheLibraryOnTheStore(): void
    {
        $knowledge = new Knowledge(new InMemoryKnowledgeStore());
        $knowledge->record('duke-ghoul', 'c1', 'The duke is a ghoul');

        $journal = new Journal($this->store, $knowledge);
        $gm = new Reader('gm', new KnowledgeSnapshot('c1', true, []));
        $ben = new Reader('ben', new KnowledgeSnapshot('c1', false, []));

        $draft = $journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 12', 's12');
        $written = $journal->write('e1', $draft->version, [new Block('b1', 'The siege.'), new Block('b2', 'The duke is a ghoul.', BlockKind::Text, Audience::Everyone, 'duke-ghoul')]);
        $journal->publish('e1', $written->version, new DateTimeImmutable('2026-12-01T20:00:00Z'));

        self::assertCount(2, $journal->read('e1', $gm)->blocks);
        self::assertCount(1, $journal->read('e1', $ben)->blocks);
        self::assertSame(3, $journal->entry('e1')->version);
    }

    public function testThePagesOfAnAuthorsEntriesInEveryJournal(): void
    {
        $this->store->save(new Entry('e1', 'c1', Genre::Solo, 'member:8', 'One', [new Block('b1', 'One'), new Block('b2', 'Two')]));
        $this->store->save(new Entry('e2', 'c1', Genre::Solo, 'member:9', 'Not theirs', [new Block('b1', 'Other')]));
        $this->store->save(new Entry('e3', 'c2', Genre::Solo, 'member:8', 'Three', [new Block('b1', 'Three')]));
        $this->store->save(new Entry('e4', 'c1', Genre::Solo, 'member:8', 'Four'));

        $first = $this->store->authoredBy('member:8', 0, 2);
        self::assertSame([1, 3], array_keys($first));
        self::assertSame(['e1', 'e3'], array_map(static fn (Entry $entry): string => $entry->id, array_values($first)));
        self::assertSame(['One', 'Two'], array_map(static fn (Block $block): string => $block->text, $first[1]->blocks));
        self::assertSame(['Three'], array_map(static fn (Block $block): string => $block->text, $first[3]->blocks));

        $second = $this->store->authoredBy('member:8', 3, 2);
        self::assertSame([4], array_keys($second));
        self::assertSame([], $second[4]->blocks);
        self::assertSame([], $this->store->authoredBy('member:8', 4));
        self::assertSame([1], array_keys($this->store->authoredBy('member:8', 0, 1)));
        self::assertSame([1], array_keys($this->store->authoredBy('member:8', 0, 0)), 'A page holds one entry at least.');
        self::assertCount(3, $this->store->authoredBy('member:8', 0));
    }

    public function testAPageHoldsFiveHundredEntriesByDefault(): void
    {
        for ($i = 1; $i <= 501; ++$i) {
            $this->store->save(new Entry('p-'.$i, 'c1', Genre::Solo, 'member:8', 'Page'));
        }

        self::assertCount(500, $this->store->authoredBy('member:8', 0));
    }

    public function testAnAuthorIsErasedWithEveryEntryAndBlockOfTheirs(): void
    {
        $this->authors();

        $erased = $this->store->eraseAuthor('member:8');

        self::assertSame([
            ['entry' => 'summary', 'journal' => 'c1'],
            ['entry' => 'diary', 'journal' => 'c1'],
            ['entry' => 'draft', 'journal' => 'c1'],
            ['entry' => 'secret', 'journal' => 'c2'],
        ], $erased);
        self::assertSame(['other'], $this->connection->fetchFirstColumn('SELECT id FROM '.JournalTables::ENTRIES));
        self::assertSame(['other', 'other', 'other'], $this->connection->fetchFirstColumn('SELECT entry_id FROM '.JournalTables::BLOCKS));
        self::assertSame([], $this->store->eraseAuthor('member:8'), 'Erased again, nothing is left.');
    }

    public function testUnderAPseudonymThePublishedSessionSummariesStayWithoutTheirAuthorsOwnBlocks(): void
    {
        $this->authors();

        $erased = $this->store->eraseAuthor('member:8', 'erased:1');

        self::assertSame([
            ['entry' => 'diary', 'journal' => 'c1'],
            ['entry' => 'draft', 'journal' => 'c1'],
            ['entry' => 'secret', 'journal' => 'c2'],
        ], $erased);
        $summary = $this->store->entry('summary');
        self::assertNotNull($summary);
        self::assertSame(['erased:1', 2], [$summary->author, $summary->version]);
        self::assertSame(['b1', 'b2'], array_map(static fn (Block $block): string => $block->id, $summary->blocks));
        self::assertSame('member:9', $this->held('other')->author);
        self::assertSame(1, $this->held('other')->version);
        self::assertCount(3, $this->held('other')->blocks, 'The blocks only the author of another entry reads stay.');
        self::assertSame([], $this->connection->fetchFirstColumn('SELECT id FROM '.JournalTables::ENTRIES." WHERE author = 'member:8'"));
    }

    public function testAnAuthorIsNotErasedUnderTheirOwnIdentifier(): void
    {
        $this->authors();

        try {
            $this->store->eraseAuthor('member:8', 'member:8');
            self::fail('The pseudonym is not the author.');
        } catch (InvalidJournal) {
        }

        self::assertSame(5, $this->store->countEntries('c1') + $this->store->countEntries('c2'));
    }

    public function testManyEntriesAreErasedByChunks(): void
    {
        for ($i = 1; $i <= 501; ++$i) {
            $this->store->save(new Entry('e'.$i, 'c1', Genre::Solo, 'member:8', 'Entry', [new Block('b1', 'Text')]));
        }

        self::assertCount(501, $this->store->eraseAuthor('member:8'));
        self::assertSame(0, $this->store->countEntries('c1'));
        self::assertSame(0, $this->rows(JournalTables::BLOCKS));
    }

    /**
     * @param array<string, mixed> $changes
     */
    #[DataProvider('corruptRows')]
    public function testARowOutOfItsShapeIsRefused(string $table, array $changes): void
    {
        $this->store->save(new Entry('e1', 'c1', Genre::Session, 'gm', 'Session', [new Block('b1', 'Text')], Audience::Everyone, 's1', EntryState::Published, new DateTimeImmutable('2026-12-01T20:00:00Z')));
        $this->connection->update($table, $changes, JournalTables::ENTRIES === $table ? ['id' => 'e1'] : ['entry_id' => 'e1']);

        $this->expectException(InvalidJournal::class);

        $this->store->entry('e1');
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function corruptRows(): iterable
    {
        yield 'genre' => [JournalTables::ENTRIES, ['genre' => 'epic']];
        yield 'state' => [JournalTables::ENTRIES, ['state' => 'gone']];
        yield 'audience' => [JournalTables::ENTRIES, ['audience' => 'all']];
        yield 'time' => [JournalTables::ENTRIES, ['published_at' => '2026-12-01 20:00:00']];
        yield 'time with more' => [JournalTables::ENTRIES, ['published_at' => '2026-12-01T20:00:00.000000Zx']];
        yield 'kind' => [JournalTables::BLOCKS, ['kind' => 'map']];
        yield 'origin' => [JournalTables::BLOCKS, ['origin' => 'copied']];
        yield 'block audience' => [JournalTables::BLOCKS, ['audience' => 'all']];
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

    private function held(string $id): Entry
    {
        $entry = $this->store->entry($id);
        self::assertNotNull($entry);

        return $entry;
    }

    private function rows(string $table): int
    {
        return Rows::integer($this->connection->fetchOne('SELECT COUNT(*) FROM '.$table));
    }

    /**
     * Five entries: four of member:8 — a published session summary for everyone with a block only its author reads, a
     * character's journal, a draft summary, a published summary for the game master in another journal — and one of
     * member:9 with a block only its author reads.
     */
    private function authors(): void
    {
        $at = new DateTimeImmutable('2026-12-01T20:00:00Z');
        $this->store->save(new Entry('summary', 'c1', Genre::Session, 'member:8', 'Session 1', [
            new Block('b1', 'The siege.'),
            new Block('b2', 'For the game master.', BlockKind::Text, Audience::GameMaster),
            new Block('b3', 'My own note.', BlockKind::Text, Audience::Author),
        ], Audience::Everyone, 's1', EntryState::Published, $at));
        $this->store->save(new Entry('diary', 'c1', Genre::Character, 'member:8', 'Mira', [new Block('b1', 'Dear diary')], Audience::Author, 'mira', EntryState::Published, $at));
        $this->store->save(new Entry('other', 'c1', Genre::Session, 'member:9', 'Session 2', [
            new Block('b1', 'The duel.'),
            new Block('b2', 'Mine.', BlockKind::Text, Audience::Author),
            new Block('b3', 'Also mine.', BlockKind::Text, Audience::Author),
        ], Audience::Everyone, 's2'));
        $this->store->save(new Entry('draft', 'c1', Genre::Session, 'member:8', 'Session 3', [new Block('b1', 'Draft')], Audience::Everyone, 's3'));
        $this->store->save(new Entry('secret', 'c2', Genre::Session, 'member:8', 'Session 1', [new Block('b1', 'Hidden')], Audience::GameMaster, 's1', EntryState::Published, $at));
    }
}
