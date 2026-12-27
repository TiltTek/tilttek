<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DeadlockException;
use Doctrine\DBAL\TransactionIsolationLevel;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Throwable;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\Exception\ShelfConflict;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelfBundle\Application\Attempts;
use Tilttek\GameShelfBundle\Domain\Model\CopyRecord;
use Tilttek\GameShelfBundle\Domain\Model\NoteRecord;
use Tilttek\GameShelfBundle\Domain\Model\ShelfRecord;
use Tilttek\GameShelfBundle\Domain\Model\WishRecord;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\GameShelfBundle\Infrastructure\Privacy\GameShelfPrivacy;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Database;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Site;
use Tilttek\GameShelfBundle\Tests\Unit\Infrastructure\Doctrine\ShelfRegistryTestCase;

/**
 * The contract of the store, then the shelves, on a real server: two connections stand for two requests.
 */
abstract class ServerTestCase extends ShelfRegistryTestCase
{
    protected string $url = '';

    private ?Connection $connection = null;

    private ?Connection $second = null;

    /**
     * The variables of the server's URL, the package's own first.
     *
     * @return list<string>
     */
    abstract protected static function variables(): array;

    /**
     * Makes the server say that the transaction lost a deadlock.
     */
    abstract protected static function deadlock(Connection $connection): void;

    #[Override]
    protected function setUp(): void
    {
        $this->url = ServerDatabase::url(...static::variables()) ?? self::markTestSkipped(\sprintf('Set %s, or run phil-dev services, to test against a real server.', implode(' or ', static::variables())));
        $this->connection = ServerDatabase::connect($this->url);
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->connection?->close();
        $this->second?->close();
        $this->connection = null;
        $this->second = null;
    }

    public function testAMigrationGeneratedAgainChangesNothing(): void
    {
        // The packages of the monorepo share one database.
        $this->connection()->getConfiguration()->setSchemaAssetsFilter(static fn (string $name): bool => str_starts_with($name, 'tilttek_game_shelf_'));
        $manager = Database::manager($this->connection());
        $classes = $manager->getMetadataFactory()->getAllMetadata();

        self::assertCount(4, $classes);
        self::assertSame([], new SchemaTool($manager)->getUpdateSchemaSql($classes));
    }

    /**
     * Two windows place a first copy at once: both are kept.
     */
    public function testTwoFirstCopiesAtOnce(): void
    {
        $site = $this->site();
        $other = $this->other();
        $site->store->before = [static function () use ($other): void {
            $other->shelves->place('ada', new Copy('box-1', 'azul'));
        }];
        Attempts::run(static fn (): Shelf => $site->shelves->place('ada', new Copy('box-2', 'chess')));

        self::assertSame(['box-1', 'box-2'], $this->copies($site));
    }

    /**
     * A shelf changed between two statements of its reading is read again.
     */
    public function testAShelfIsNeverAMixOfTwoVersions(): void
    {
        $site = $this->site();
        $site->shelves->place('ada', new Copy('box', 'azul'));

        $other = $this->other();
        $changes = 0;
        $connection = ServerDatabase::rival($this->url, static function (string $query) use ($other, &$changes): void {
            if ($changes < 1 && str_contains($query, WishRecord::TABLE)) {
                ++$changes;
                $other->rows->save($other->rows->shelf('ada')->withoutCopy('box')->withWish(new Wish('azul')));
            }
        });

        $read = new Site($connection)->rows->shelf('ada');
        $connection->close();

        self::assertSame([1, 0, 1, 2], [$changes, \count($read->copies()), \count($read->wishes()), $read->version]);
    }

    /**
     * The application's transaction reads what it read at first: a change made meanwhile is a conflict at each attempt on
     * MySQL, and the end of the transaction on PostgreSQL.
     */
    public function testATransactionThatReadsOneMomentCannotTryAgain(): void
    {
        $site = $this->site();
        $site->shelves->place('ada', new Copy('box-1', 'azul'));

        $connection = $this->connection();
        $connection->setTransactionIsolation(TransactionIsolationLevel::REPEATABLE_READ);
        $connection->beginTransaction();
        self::assertSame(['box-1'], $this->copies($site));

        $this->other()->shelves->place('ada', new Copy('box-2', 'chess'));
        self::assertSame(['box-1'], $this->copies($site));

        $refusal = null;

        try {
            Attempts::run(static fn (): Shelf => $site->shelves->place('ada', new Copy('box-3', 'azul')));
        } catch (Throwable $throwable) {
            $refusal = $throwable;
        }

        self::assertInstanceOf($connection->isRollbackOnly() ? DeadlockException::class : ShelfConflict::class, $refusal);
        $connection->rollBack();

        Attempts::run(static fn (): Shelf => $site->shelves->place('ada', new Copy('box-3', 'azul')));
        self::assertSame(['box-1', 'box-2', 'box-3'], $this->copies($site));
    }

    public function testADeadlockIsUndoneWhole(): void
    {
        $site = $this->site();
        $shelf = $site->shelves->place('ada', new Copy('box-1', 'azul'));
        $connection = $this->connection();

        try {
            Atomic::run($connection, static function () use ($site, $shelf, $connection): void {
                $site->rows->save($shelf->withCopy(new Copy('box-2', 'chess')));
                static::deadlock($connection);
            });
            self::fail('The server refuses.');
        } catch (DeadlockException) {
            self::assertSame([0, ['box-1']], [$connection->getTransactionNestingLevel(), $this->copies($site)]);
        }

        $connection->beginTransaction();

        try {
            Atomic::run($connection, static function () use ($connection): void {
                static::deadlock($connection);
            });
            self::fail('The server refuses.');
        } catch (DeadlockException) {
            self::assertTrue($connection->isRollbackOnly());
            $connection->rollBack();
        }

        self::assertSame(['box-1'], $this->copies($site));
    }

    public function testAConflictLeavesTheTransactionOfTheApplicationUsable(): void
    {
        $site = $this->site();
        $shelf = $site->shelves->place('ada', new Copy('box-1', 'azul'));
        $this->connection()->beginTransaction();
        $site->shelves->place('ada', new Copy('box-2', 'chess'));

        // A member who has a shelf already is refused by the server itself, which PostgreSQL makes the end of a transaction.
        self::assertConflict(static fn (): Shelf => $site->rows->save($shelf->withVersion(0)));

        $site->shelves->place('bob', new Copy('box', 'azul'));
        $this->connection()->commit();

        self::assertSame([['box-1', 'box-2'], ['box']], [$this->copies($this->other()), $this->copies($this->other(), 'bob')]);
    }

    public function testTheErasureLeavesNoTrace(): void
    {
        $site = $this->site();
        $site->rows->save(self::full());
        $site->shelves->place('Ada', new Copy('box', 'azul'));

        $privacy = new GameShelfPrivacy($site->rows, $site->rows, $site->forgetter);
        $ada = DataSubject::fromString('ada');
        self::assertCount(3, (array) ($privacy->export($ada)['copies'] ?? []));
        self::assertEquals($privacy->erase($ada), $privacy->erase($ada));

        self::assertSame([1, 1, 0, 0], array_map($this->rowsOf(...), [ShelfRecord::TABLE, CopyRecord::TABLE, WishRecord::TABLE, NoteRecord::TABLE]));
        self::assertSame(['box'], $this->copies($site, 'Ada'));
    }

    /**
     * The driver of PostgreSQL cuts a text at its first null character.
     */
    public function testAnIdentifierWithANullCharacterIsNobodys(): void
    {
        $site = $this->site();
        $site->shelves->place('ada', new Copy('box', 'azul'));
        $site->rows->showAtNights('ada', true);

        self::assertFalse($site->rows->showsAtNights("ada\0"));
        self::assertSame([], [...$site->rows->bringable(["ada\0"], 5)]);
        $site->rows->showAtNights("ada\0", false);
        self::assertTrue($site->rows->showsAtNights('ada'));
    }

    /**
     * @return list<string>
     */
    private function copies(Site $site, string $member = 'ada'): array
    {
        return array_map(static fn (Copy $copy): string => $copy->id, $site->rows->shelf($member)->copies());
    }

    protected function site(): Site
    {
        return new Site($this->connection());
    }

    protected function other(): Site
    {
        return new Site($this->rival());
    }

    protected function rival(): Connection
    {
        return $this->second ??= ServerDatabase::open($this->url);
    }

    #[Override]
    protected function connection(): Connection
    {
        return $this->connection ?? self::fail('The server is connected in setUp().');
    }
}
