<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Journal\Audience;
use Tilttek\Journal\Block;
use Tilttek\Journal\Entry;
use Tilttek\Journal\EntryState;
use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Exception\JournalConflict;
use Tilttek\Journal\Genre;
use Tilttek\JournalBundle\Infrastructure\Doctrine\DbalJournalStore;
use Tilttek\JournalBundle\Infrastructure\Doctrine\JournalTables;
use Tilttek\JournalBundle\Infrastructure\Doctrine\Rows;
use Tilttek\JournalBundle\Tests\Unit\Fixture\Database;
use Tilttek\JournalBundle\Tests\Unit\Fixture\Locked;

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
