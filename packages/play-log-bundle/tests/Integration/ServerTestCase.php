<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Integration;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DeadlockException;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\DbalPlayStore;
use Tilttek\PlayLogBundle\Infrastructure\Privacy\PlayLogPrivacy;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Database;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Site;
use Tilttek\PlayLogBundle\Tests\Unit\Infrastructure\Doctrine\PlayStoreTestCase;

/**
 * The contract of the store, then the log, on a real server: two connections stand for two requests.
 */
abstract class ServerTestCase extends PlayStoreTestCase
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
        $this->connection()->getConfiguration()->setSchemaAssetsFilter(static fn (string $name): bool => str_starts_with($name, 'tilttek_play_log_'));
        $manager = Database::manager($this->connection());
        $classes = $manager->getMetadataFactory()->getAllMetadata();

        self::assertCount(3, $classes);
        self::assertSame([], new SchemaTool($manager)->getUpdateSchemaSql($classes));
    }

    public function testThePeriodsOfAnAddressAreReadToTheirBounds(): void
    {
        $store = $this->store();
        $this->fill($store);
        $query = PlayQuery::recordedBy('ada')->between(new DateTimeImmutable('1900-01-01'), new DateTimeImmutable('3000-01-01'));

        self::assertSame([3, ['b', 'c', 'a']], [$store->count($query), $this->ids($store, $query)]);
    }

    public function testTwoWritersOfOneVersion(): void
    {
        $site = $this->site();
        $other = $this->other();
        $play = $site->play(with: ['bob', 'cleo']);
        $other->store->save($play->withSeats([new Seat('ada', 1, false, true)]));

        self::assertConflict(static fn (): Play => $site->store->save($play->withSeats([new Seat('ada', 2, false, true)])));
        self::assertEquals([new Seat('ada', 1, false, true)], $site->log->play('one')->seats);

        self::assertConflict(static fn (): Play => $site->store->save(new Play('one', 'chess', 'bob', [new Seat()])));
        self::assertConflict(static function () use ($site, $play): void {
            $site->store->delete($play);
        });
        $other->log->delete('one', 'ada');
        self::assertConflict(static fn (): Play => $site->store->save($play->withVersion(2)));
        self::assertNull($site->store->play('one'));
    }

    public function testADeadlockIsAConflictAndWritesNothing(): void
    {
        $site = $this->site();
        $play = $site->play();
        $connection = $this->connection();

        try {
            Atomic::run($connection, static function () use ($site, $play, $connection): void {
                $site->store->save($play);
                static::deadlock($connection);
            });
            self::fail('The server refuses.');
        } catch (DeadlockException) {
            self::assertSame([0, 1], [$connection->getTransactionNestingLevel(), $site->log->play('one')->version]);
        }
    }

    public function testADeadlockInATransactionOfTheApplicationIsItsOwn(): void
    {
        $connection = $this->connection();
        $site = $this->site();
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

        self::assertNull($site->store->play('one'));
    }

    public function testAConflictLeavesTheTransactionOfTheApplicationUsable(): void
    {
        $site = $this->site();
        $site->play();
        $this->connection()->beginTransaction();
        $site->log->confirm('one', 'bob');

        // An identifier taken is refused by the server itself, which PostgreSQL makes the end of a transaction.
        self::assertConflict(static fn (): Play => $site->store->save(new Play('one', 'azul', 'bob', [new Seat()])));
        $site->play('two');
        $this->connection()->commit();

        self::assertTrue($this->other()->log->play('one')->seat('bob')?->confirmed);
        self::assertSame('two', $this->other()->log->play('two')->id);
    }

    public function testAnErasureLeavesNoTrace(): void
    {
        $site = $this->site();
        $site->play('logged');
        $site->play('seated', ['ada'], by: 'bob');
        $site->play('declined', ['ada'], by: 'bob');
        $site->log->decline('declined', 'ada');

        $privacy = new PlayLogPrivacy($site->log, $site->store, $site->access);
        $ada = DataSubject::fromString('ada');
        self::assertCount(3, (array) ($privacy->export($ada)['plays'] ?? []));
        self::assertEquals($privacy->erase($ada), $privacy->erase($ada));
        self::assertSame([[], ['declined', 'seated']], [$privacy->export($ada), $this->ids($site->store, PlayQuery::recordedBy('bob'))]);
    }

    #[Override]
    protected function store(): DbalPlayStore
    {
        return new DbalPlayStore($this->connection());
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

    protected function connection(): Connection
    {
        return $this->connection ?? self::fail('The server is connected in setUp().');
    }
}
