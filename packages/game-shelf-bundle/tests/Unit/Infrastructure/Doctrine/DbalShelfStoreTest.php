<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Infrastructure\Doctrine;

use Doctrine\DBAL\Exception\DeadlockException;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\LockWaitTimeoutException;
use Doctrine\DBAL\Exception\SyntaxErrorException;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\Exception\InvalidShelf;
use Tilttek\GameShelf\Note;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelfBundle\Domain\Model\CopyRecord;
use Tilttek\GameShelfBundle\Domain\Model\NoteRecord;
use Tilttek\GameShelfBundle\Domain\Model\ShelfRecord;
use Tilttek\GameShelfBundle\Domain\Model\WishRecord;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\DbalShelfStore;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\Rows;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Database;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Exception\DriverFailure;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\RivalConnection;

#[CoversClass(DbalShelfStore::class)]
#[CoversClass(Rows::class)]
final class DbalShelfStoreTest extends ShelfRegistryTestCase
{
    private RivalConnection $connection;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = RivalConnection::sqlite();
    }

    #[Override]
    protected function connection(): RivalConnection
    {
        return $this->connection;
    }

    public function testOnlyTheRowsThatDifferAreWritten(): void
    {
        $store = $this->store();
        $shelf = $store->save(self::full());

        self::assertSame(['shelf'], $this->written($shelf));
        self::assertSame(['shelf', 'copy'], $this->written($shelf->withCopy(new Copy('box-2', 'chess', edition: 'German'))->withVersion(2)));
        self::assertSame(['shelf', 'copy', 'wish', 'wish'], $this->written($store->shelf('ada')->withoutCopy('box-1')->withWishBefore('chess', 'azul')));
        self::assertSame(['shelf', 'note'], $this->written($store->shelf('ada')->withNote(new Note('go', plays: 2))));
        // A row added is written by the statement that writes them all.
        self::assertSame(['shelf'], $this->written($store->shelf('ada')->withWish(new Wish('late'))));
        self::assertSame([1, 2, 3, 4, 5], $this->connection->fetchFirstColumn('SELECT position FROM '.WishRecord::TABLE.' ORDER BY position'));
    }

    /**
     * The tables a shelf is written to, by statement.
     *
     * @return list<string>
     */
    private function written(Shelf $shelf): array
    {
        $this->connection->written = [];
        $this->store()->save($shelf);

        return array_map(static fn (string $table): string => substr($table, \strlen('tilttek_game_shelf_')), $this->connection->written);
    }

    /**
     * A member may remove thousands of copies at once.
     */
    public function testTheCopiesThatGoAreDeletedTogether(): void
    {
        $store = $this->store();
        $kept = new Shelf('bob', [new Copy('box-1', 'azul')]);
        $store->save($kept);
        $shelf = $store->save(new Shelf('ada', [...array_map(static fn (int $number): Copy => new Copy('box-'.$number, 'azul'), range(1, 501)), new Copy('stays', 'go')], [new Wish('azul')]));

        // Those two, and the one that stays: its place changed.
        self::assertSame(['shelf', 'copy', 'copy'], $this->written(new Shelf('ada', [new Copy('stays', 'go')], $shelf->wishes(), version: $shelf->version)));
        self::assertEquals(new Shelf('ada', [new Copy('stays', 'go')], [new Wish('azul')], version: 2), $store->shelf('ada'));
        self::assertEquals($kept->copies(), $store->shelf('bob')->copies());
    }

    /**
     * SQLite ignores the foreign keys unless told otherwise.
     */
    public function testAShelfDeletedLeavesNoRowWithoutForeignKeys(): void
    {
        $connection = Database::sqlite(foreignKeys: false);
        $store = new DbalShelfStore($connection);
        $store->delete($store->save(self::full()));

        foreach ([ShelfRecord::TABLE, CopyRecord::TABLE, WishRecord::TABLE, NoteRecord::TABLE] as $table) {
            self::assertSame([], $connection->fetchAllAssociative('SELECT * FROM '.$table), $table);
        }
    }

    public function testNoShelfIsReadOnceTheLimitIsReached(): void
    {
        $store = $this->store();

        foreach (['ada', 'bob'] as $member) {
            $store->save(new Shelf($member, [new Copy('box', 'azul')]));
            $store->showAtNights($member, true);
        }

        $reads = 0;
        $this->connection->reads = static function () use (&$reads): void {
            ++$reads;
        };
        self::assertCount(1, [...$store->bringable(['ada', ...array_fill(0, 500, 'nobody'), 'bob'], 1)]);
        self::assertSame(1, $reads);
    }

    /**
     * The driver of PostgreSQL would cut it, and find the shelf of another member.
     */
    public function testAnIdentifierWithANullCharacterIsNeverAsked(): void
    {
        $this->store()->save(new Shelf('ada', [new Copy('box', 'azul')]));
        $this->connection->asked = [];

        self::assertFalse($this->store()->showsAtNights("ada\0"));
        self::assertSame([], $this->connection->asked);
    }

    public function testAFailureOfTheDatabaseThatPassesIsAConflict(): void
    {
        $store = $this->store();
        $shelf = $store->save(new Shelf('ada'));

        foreach ([DeadlockException::class, LockWaitTimeoutException::class, ForeignKeyConstraintViolationException::class] as $class) {
            $this->connection->failure = new $class(new DriverFailure(), null);
            self::assertConflict(static fn (): Shelf => $store->save($shelf));
            self::assertConflict(static function () use ($store, $shelf): void {
                $store->delete($shelf);
            });
        }

        $this->connection->failure = new SyntaxErrorException(new DriverFailure(), null);
        $this->expectExceptionObject($this->connection->failure);
        $store->save($shelf);
    }

    public function testADeadlockInTheTransactionOfTheApplicationGoesThrough(): void
    {
        $store = $this->store();
        $shelf = $store->save(new Shelf('ada'));
        $this->connection->beginTransaction();

        $this->connection->failure = new LockWaitTimeoutException(new DriverFailure(), null);
        self::assertConflict(static fn (): Shelf => $store->save($shelf));

        $deadlock = new DeadlockException(new DriverFailure(), null);
        $this->connection->failure = $deadlock;
        $this->expectExceptionObject($deadlock);
        $store->save($shelf);
    }

    public function testAShelfIsNeverAMixOfTwoVersions(): void
    {
        $store = $this->store();
        $store->save(new Shelf('ada', [new Copy('box', 'azul')]));

        $rival = 0;
        $this->connection->reads = function (string $query) use ($store, &$rival): void {
            if ($rival < 1 && str_contains($query, WishRecord::TABLE)) {
                ++$rival;
                $this->connection->reads = null;
                $store->save($store->shelf('ada')->withoutCopy('box')->withWish(new Wish('azul')));
            }
        };

        $read = $store->shelf('ada');
        self::assertSame([[], 1, 2], [$read->copies(), \count($read->wishes()), $read->version]);
    }

    public function testAShelfThatKeepsChangingIsAConflict(): void
    {
        $store = $this->store();
        $store->save(new Shelf('ada'));

        $changes = 0;
        $moving = function (int $most) use (&$changes): void {
            $changes = 0;
            $this->connection->reads = function (string $query) use (&$changes, $most): void {
                if ($changes < $most && str_contains($query, CopyRecord::TABLE)) {
                    ++$changes;
                    $this->connection->executeStatement('UPDATE '.ShelfRecord::TABLE.' SET version = version + 1');
                }
            };
        };

        $moving(4);
        self::assertSame(5, $store->shelf('ada')->version);

        $moving(9);
        self::assertConflict(static fn (): Shelf => $store->shelf('ada'));
        self::assertSame(5, $changes);
    }

    public function testAShelfDeletedOrMadeAgainUnderItsReadingIsReadAgain(): void
    {
        $store = $this->store();
        $store->save(new Shelf('zoe'));
        $store->save(new Shelf('ada', [new Copy('box', 'azul')]));

        $this->connection->reads = function (string $query) use ($store): void {
            if (str_contains($query, NoteRecord::TABLE)) {
                $this->connection->reads = null;
                $store->delete($store->shelf('ada'));
            }
        };
        self::assertEquals(new Shelf('ada'), $store->shelf('ada'));

        $store->save(new Shelf('ada', [new Copy('box', 'azul')]));
        $this->connection->reads = function (string $query) use ($store): void {
            if (str_contains($query, NoteRecord::TABLE)) {
                $this->connection->reads = null;
                $store->delete($store->shelf('ada'));
                $this->connection->executeStatement('INSERT INTO '.ShelfRecord::TABLE." (seq, member, shelf_visibility, wishlist_visibility, nights, version) VALUES (99, 'ada', 'private', 'private', 0, 1)");
            }
        };
        self::assertSame([[], 1], [$store->shelf('ada')->copies(), $store->shelf('ada')->version]);
    }

    public function testAnIdentifierCutByADriverIsNobodys(): void
    {
        $store = $this->store();
        $store->save(new Shelf('ada'));
        $store->showAtNights('ada', true);

        self::assertFalse($store->showsAtNights("ada\0"));
    }

    public function testARowChangedBySomethingElseIsRefused(): void
    {
        $store = $this->store();
        $store->save(self::full());

        $this->connection->executeStatement('UPDATE '.ShelfRecord::TABLE." SET shelf_visibility = 'everyone'");

        $this->expectException(InvalidShelf::class);
        $this->expectExceptionMessageIsOrContains('A row of the game shelves holds an unknown visibility.');
        $store->shelf('ada');
    }
}
