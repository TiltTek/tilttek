<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DeadlockException;
use Doctrine\DBAL\TransactionIsolationLevel;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Throwable;
use Tilttek\GameNight\Exception\NightConflict;
use Tilttek\GameNight\Exception\NightRefused;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNight\Registration;
use Tilttek\GameNight\Table;
use Tilttek\GameNightBundle\Application\Attempts;
use Tilttek\GameNightBundle\Application\NightQuery;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\GameNightBundle\Infrastructure\Privacy\GameNightPrivacy;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Database;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Site;
use Tilttek\GameNightBundle\Tests\Unit\Infrastructure\Doctrine\NightCatalogTestCase;

/**
 * The contract of the store, then the nights, on a real server: two connections stand for two requests.
 */
abstract class ServerTestCase extends NightCatalogTestCase
{
    use ClockSensitiveTrait;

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
        self::mockTime();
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
        $this->connection()->getConfiguration()->setSchemaAssetsFilter(static fn (string $name): bool => str_starts_with($name, 'tilttek_game_night_'));
        $manager = Database::manager($this->connection());
        $classes = $manager->getMetadataFactory()->getAllMetadata();

        self::assertCount(4, $classes);
        self::assertSame([], new SchemaTool($manager)->getUpdateSchemaSql($classes));
    }

    /**
     * Two members sign up at once for the last place: one has it, the other waits.
     */
    public function testTheLastPlaceIsGivenOnce(): void
    {
        $site = $this->site();
        $site->night(seats: 1);

        $other = $this->other();
        $site->store->before = [static function () use ($other): void {
            $other->nights->register('one', 'bob');
        }];
        Attempts::run(static fn (): Registration => $site->nights->register('one', 'ada'));

        self::assertSame(['+bob', 'ada'], $site->members());
    }

    public function testASignUpWhileATableIsAddedOrTheNightCancelled(): void
    {
        $site = $this->site();
        $site->night(members: ['bob'], seats: 1);

        $other = $this->other();
        $site->store->before = [static function () use ($other): void {
            $other->nights->addTable('one', new Table('second', 3));
        }];
        Attempts::run(static fn (): Registration => $site->nights->register('one', 'ada', true));
        self::assertSame([['+bob', '+ada'], 4], [$site->members(), array_sum(array_column($site->nights->get('one')->tables, 'seats'))]);

        $site->store->before = [static function () use ($other): void {
            $other->nights->cancel('one');
        }];

        self::assertInstanceOf(NightRefused::class, $this->refusal($site, 'cleo'));
        self::assertSame([['+bob', '+ada'], NightStatus::Cancelled], [$site->members(), $site->nights->get('one')->status]);
    }

    /**
     * The application's transaction reads what it read at first: a change made meanwhile is a conflict at each attempt on
     * MySQL, and the end of the transaction on PostgreSQL.
     */
    public function testATransactionThatReadsOneMomentCannotTryAgain(): void
    {
        $site = $this->site();
        $site->night();

        $connection = $this->connection();
        $connection->setTransactionIsolation(TransactionIsolationLevel::REPEATABLE_READ);
        $connection->beginTransaction();
        self::assertSame([], $site->members());
        $this->other()->nights->register('one', 'bob');
        self::assertSame([], $site->members());

        $refusal = $this->refusal($site, 'ada');
        self::assertInstanceOf($connection->isRollbackOnly() ? DeadlockException::class : NightConflict::class, $refusal);
        $connection->rollBack();

        Attempts::run(static fn (): Registration => $site->nights->register('one', 'ada'));
        self::assertSame(['+bob', '+ada'], $site->members());
    }

    public function testTwoWritersOfOneVersion(): void
    {
        $site = $this->site();
        $other = $this->other();
        $night = $site->night();
        $other->nights->register('one', 'bob');

        self::assertConflict(static fn (): GameNight => $site->rows->save($night->registered('ada')));
        self::assertConflict(static fn (): GameNight => $site->rows->save($night->withVersion(0)));
        self::assertConflict(static function () use ($site, $night): void {
            $site->rows->delete($night);
        });
        self::assertSame(['+bob'], $site->members());

        $other->rows->delete($other->nights->get('one'));
        self::assertConflict(static fn (): GameNight => $site->rows->save($night->withVersion(3)));
        self::assertSame(0, $site->rows->count(NightQuery::all()));
    }

    public function testADeadlockIsUndoneWhole(): void
    {
        $site = $this->site();
        $night = $site->night();
        $connection = $this->connection();

        try {
            Atomic::run($connection, static function () use ($site, $night, $connection): void {
                $site->rows->save($night->registered('ada'));
                static::deadlock($connection);
            });
            self::fail('The server refuses.');
        } catch (DeadlockException) {
            self::assertSame([0, []], [$connection->getTransactionNestingLevel(), $site->members()]);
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

        self::assertSame([], $site->members());
    }

    public function testAConflictLeavesTheTransactionOfTheApplicationUsable(): void
    {
        $site = $this->site();
        $night = $site->night();
        $this->connection()->beginTransaction();
        $site->nights->register('one', 'ada');

        // An identifier taken is refused by the server itself, which PostgreSQL makes the end of a transaction.
        self::assertConflict(static fn (): GameNight => $site->rows->save($night->withVersion(0)));
        $site->night('two', ['bob']);
        $this->connection()->commit();

        self::assertSame([['+ada'], ['+bob']], [$this->other()->members(), $this->other()->members('two')]);
    }

    public function testTheErasureLeavesNoTrace(): void
    {
        $site = $this->site();
        $site->night(members: ['ada', 'bob', 'cleo']);
        $site->night('hosted', ['Ada'], host: 'ada');
        $site->nights->addTable('hosted', new Table('second', 2, 'azul', 'ada'));

        $privacy = new GameNightPrivacy($site->rows, $site->forgetter);
        $ada = DataSubject::fromString('ada');
        self::assertCount(2, (array) ($privacy->export($ada)['nights'] ?? []));
        self::assertEquals($privacy->erase($ada), $privacy->erase($ada));
        self::assertSame([[], ['+bob', '+cleo'], ['+Ada']], [$privacy->export($ada), $site->members(), $site->members('hosted')]);
    }

    /**
     * Why the member is not signed up.
     */
    private function refusal(Site $site, string $member): ?Throwable
    {
        try {
            Attempts::run(static fn (): Registration => $site->nights->register('one', $member));
        } catch (Throwable $throwable) {
            return $throwable;
        }

        return null;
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
