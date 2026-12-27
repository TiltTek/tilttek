<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DeadlockException;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use RuntimeException;
use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionScheduler;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalSessionStore;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Database;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Site;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Infrastructure\Doctrine\SessionStoreTestCase;

/**
 * The contract of the store, then the whole of the bundle, on a real server: two connections stand for two requests.
 */
abstract class ServerTestCase extends SessionStoreTestCase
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
        $this->connection()->getConfiguration()->setSchemaAssetsFilter(static fn (string $name): bool => str_starts_with($name, 'tilttek_session_scheduler_'));
        $manager = Database::manager($this->connection());
        $classes = $manager->getMetadataFactory()->getAllMetadata();

        self::assertCount(6, $classes);
        self::assertSame([], new SchemaTool($manager)->getUpdateSchemaSql($classes));
    }

    public function testMembersThatDifferByCaseAreTwo(): void
    {
        $site = $this->site();
        $site->series(players: ['Alix', 'alix', 'ALIX']);
        $site->series('Series', players: ['alix']);
        [$session] = $site->plan();
        $site->scheduler->confirm($session->id, 'alix');
        $site->scheduler->absent($session->id, 'Alix');

        self::assertSame([Reply::Absent, Reply::Coming, null], array_map($site->scheduler->session($session->id)->reply(...), ['Alix', 'alix', 'ALIX']));
        self::assertSame([1, 2, 1], array_map($site->store->countSeriesOf(...), ['Alix', 'alix', 'ALIX']));

        $site->feeds->issue('Alix');
        $site->feeds->issue('alix');
        $site->forgetter->forget('alix');

        self::assertSame([['Alix', 'ALIX'], []], [$site->scheduler->series('series')->players, $site->scheduler->series('Series')->players]);
        self::assertNotNull($site->feeds->givenAt('Alix'));
        self::assertNull($site->feeds->givenAt('alix'));
    }

    public function testTwoPlayersWhoAnswerAtOnceAreBothHeard(): void
    {
        $site = $this->site();
        $site->series();
        [$session] = $site->plan();
        $other = $this->other();
        $attempts = 0;

        $site->changes->make(static function (SessionScheduler $scheduler) use ($session, $other, &$attempts): Session {
            // The first look, from which MySQL reads the session in the whole transaction.
            $scheduler->session($session->id);

            if (1 === ++$attempts) {
                $other->scheduler->confirm($session->id, 'bob');
            }

            return $scheduler->confirm($session->id, 'ada');
        });

        self::assertEquals(['ada' => Reply::Coming, 'bob' => Reply::Coming], $site->scheduler->session($session->id)->replies);
        self::assertSame(3, $site->scheduler->session($session->id)->version);
    }

    public function testAnAnswerDuringAPostponementLeavesItWhole(): void
    {
        $site = $this->site();
        $site->series();

        $planned = $site->plan(weeks: 10);
        $other = $this->other();
        $attempts = 0;

        $moved = $site->changes->make(static function (SessionScheduler $scheduler) use ($planned, $other, &$attempts): array {
            $scheduler->session($planned[5]->id);

            if (1 === ++$attempts) {
                $other->scheduler->confirm($planned[5]->id, 'ada');
            }

            return $scheduler->postpone($planned[0]->id, 7, 'gm');
        });

        self::assertCount(10, $moved);

        foreach ($planned as $session) {
            self::assertEquals($session->startsAt->modify('+7 days'), $site->scheduler->session($session->id)->startsAt);
            self::assertSame([], $site->scheduler->session($session->id)->replies);
        }
    }

    public function testAPlanMadeTwiceAtOnceIsMadeOnce(): void
    {
        $site = $this->site();
        $series = $site->series();
        $other = $this->other();
        $attempts = 0;

        $site->changes->make(static function (SessionScheduler $scheduler) use ($series, $other, &$attempts): array {
            $scheduler->series('series');

            if (1 === ++$attempts) {
                $other->scheduler->plan('series', $series->start->modify('+20 days'), 'gm');
            }

            return $scheduler->plan('series', $series->start->modify('+20 days'), 'gm');
        });

        self::assertSame(3, $site->store->countSessionsOf('ada', $site->clock->now(), null));
    }

    public function testTwoTasksRemindEachMemberOnce(): void
    {
        $site = $this->site();
        $site->series();
        $site->plan();
        $site->at('2027-03-04 20:00 America/Toronto');

        $other = $this->other();
        $other->at('2027-03-04 20:00 America/Toronto');

        $sent = 0;
        $site->sender->before = static function () use ($other, &$sent): void {
            $sent += $other->reminders->sendDue();
        };

        $sent += $site->reminders->sendDue();
        $members = [...$site->sender->members(), ...$other->sender->members()];
        sort($members);

        self::assertSame([3, ['ada', 'bob', 'gm']], [$sent, $members]);
    }

    public function testADeadlockIsAConflictTriedAgain(): void
    {
        $site = $this->site();
        $site->series();

        $planned = $site->plan();
        $attempts = 0;

        $site->changes->make(function (SessionScheduler $scheduler) use ($planned, &$attempts): void {
            $scheduler->postpone($planned[0]->id, 7, 'gm');

            if (1 === ++$attempts) {
                static::deadlock($this->connection());
            }
        });

        self::assertSame(2, $attempts);
        self::assertEquals($planned[0]->startsAt->modify('+7 days'), $site->scheduler->session($planned[0]->id)->startsAt);
        self::assertSame(0, $this->connection()->getTransactionNestingLevel());
    }

    public function testADeadlockInATransactionOfTheApplicationIsItsOwn(): void
    {
        $site = $this->site();
        $site->series();
        [$session] = $site->plan();
        $this->connection()->beginTransaction();

        try {
            $site->changes->make(function (SessionScheduler $scheduler) use ($session): void {
                $scheduler->confirm($session->id, 'ada');
                static::deadlock($this->connection());
            });
            self::fail('The application starts its transaction over.');
        } catch (DeadlockException) {
            self::assertTrue($this->connection()->isRollbackOnly());
            $this->connection()->rollBack();
        }

        self::assertSame([], $site->scheduler->session($session->id)->replies);
    }

    public function testAnErrorInATransactionOfTheApplicationLeavesItUsable(): void
    {
        $site = $this->site();
        $site->series();

        $planned = $site->plan();
        $this->connection()->beginTransaction();
        $site->scheduler->confirm($planned[1]->id, 'bob');

        try {
            $site->changes->make(static function (SessionScheduler $scheduler) use ($planned): never {
                $scheduler->postpone($planned[0]->id, 7, 'gm');

                throw new RuntimeException('The application changed its mind.');
            });
        } catch (RuntimeException) {
            $site->scheduler->confirm($planned[0]->id, 'ada');
        }

        // An identifier taken is refused by the server itself, which PostgreSQL makes the end of a transaction.
        self::assertConflict(static fn (): mixed => $site->store->saveSeries(self::seriesOf('series')));
        $this->connection()->commit();

        self::assertEquals([$planned[0]->startsAt, $planned[1]->startsAt], [$site->scheduler->session($planned[0]->id)->startsAt, $site->scheduler->session($planned[1]->id)->startsAt]);
        self::assertSame([Reply::Coming, Reply::Coming], [$site->scheduler->session($planned[0]->id)->reply('ada'), $site->scheduler->session($planned[1]->id)->reply('bob')]);
    }

    #[Override]
    protected function store(): DbalSessionStore
    {
        return new DbalSessionStore($this->connection());
    }

    protected function site(): Site
    {
        return new Site($this->connection());
    }

    protected function other(): Site
    {
        return new Site($this->second ??= ServerDatabase::open($this->url));
    }

    protected function connection(): Connection
    {
        return $this->connection ?? self::fail('The server is connected in setUp().');
    }
}
