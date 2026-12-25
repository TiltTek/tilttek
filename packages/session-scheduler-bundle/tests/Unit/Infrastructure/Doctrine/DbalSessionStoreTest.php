<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DeadlockException;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\InvalidFieldNameException;
use Doctrine\DBAL\Exception\LockWaitTimeoutException;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Exception\ScheduleConflict;
use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionStatus;
use Tilttek\SessionSchedulerBundle\Domain\Model\SessionRecord;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalSessionStore;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\Rows;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Database;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Exception\DriverFailure;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\RivalConnection;

#[CoversClass(DbalSessionStore::class)]
#[CoversClass(Atomic::class)]
#[CoversClass(Rows::class)]
final class DbalSessionStoreTest extends SessionStoreTestCase
{
    private Connection $connection;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = Database::sqlite();
    }

    #[Override]
    protected function store(): DbalSessionStore
    {
        return new DbalSessionStore($this->connection);
    }

    public function testAStartWithAFractionOfASecondIsRefused(): void
    {
        $store = $this->store();
        $store->saveSeries(self::seriesOf('s1'));

        $session = self::session('a', '2027-03-05');
        $late = new Session('a', 's1', $session->startsAt->modify('+1 microsecond'), 60);

        foreach ([$late, new Session('a', 's1', $session->startsAt, 60, $late->startsAt)] as $refused) {
            self::assertRefused('A session starts on a whole second.', static fn (): mixed => $store->save($refused));
        }

        self::assertNull($store->session('a'));
    }

    public function testASessionOfASeriesGoneIsAConflict(): void
    {
        $this->expectException(ScheduleConflict::class);
        $this->expectExceptionMessageIsOrContains('The series gone changed');

        $this->store()->save(self::session('a', '2027-03-05', 'gone'));
    }

    public function testAnIdentifierTakenSaysWhichKindItIs(): void
    {
        $store = $this->store();
        $store->saveSeries(self::seriesOf('s1'), [self::session('a', '2027-03-05')]);

        foreach ([['The series s1 changed', static fn (): Series => $store->saveSeries(self::seriesOf('s1'))], ['A session changed', static fn (): Session => $store->save(self::session('a', '2027-03-05'))]] as [$message, $write]) {
            try {
                $write();
                self::fail('The identifier is taken twice.');
            } catch (ScheduleConflict $conflict) {
                self::assertStringStartsWith($message, $conflict->getMessage());
            }
        }
    }

    public function testAConflictInATransactionOfTheApplicationLeavesItUsable(): void
    {
        $store = $this->store();
        $store->saveSeries(self::seriesOf('s1'));

        $this->connection->beginTransaction();
        $kept = $store->save(self::session('a', '2027-03-05'));
        self::assertConflict(static fn (): array => $store->saveAll([self::session('b', '2027-03-12'), self::session('a', '2027-03-05')]));
        $store->save($kept->withReply('ada', Reply::Coming));
        $this->connection->commit();

        self::assertSame([2, null], [$store->session('a')?->version, $store->session('b')]);
    }

    public function testAnErrorOfTheDatabaseIsNotAConflict(): void
    {
        $store = $this->store();
        $store->saveSeries(self::seriesOf('s1'));

        $this->connection->executeStatement('ALTER TABLE '.SessionRecord::TABLE.' RENAME COLUMN minutes TO gone');

        $this->expectException(InvalidFieldNameException::class);

        $store->save(self::session('a', '2027-03-05'));
    }

    public function testOnlyTheRepliesThatDifferAreWritten(): void
    {
        $store = $this->store();
        $store->saveSeries(self::seriesOf('s1'));

        $kept = $store->save(self::session('a', '2027-03-05')->withReply('ada', Reply::Coming)->withReply('bob', Reply::Coming));
        $this->connection->executeStatement('CREATE TABLE written (member TEXT)');
        $this->connection->executeStatement('CREATE TRIGGER w1 AFTER INSERT ON tilttek_session_scheduler_reply BEGIN INSERT INTO written VALUES (new.member); END');
        $this->connection->executeStatement('CREATE TRIGGER w2 AFTER UPDATE ON tilttek_session_scheduler_reply BEGIN INSERT INTO written VALUES (new.member); END');
        $this->connection->executeStatement('CREATE TRIGGER w3 AFTER DELETE ON tilttek_session_scheduler_reply BEGIN INSERT INTO written VALUES (old.member); END');

        $store->save($kept->withReply('bob', Reply::Absent));

        self::assertSame(['bob'], $this->connection->fetchFirstColumn('SELECT member FROM written'));
    }

    public function testThePlayersAreWrittenOnlyWhenTheyChange(): void
    {
        $store = $this->store();
        $kept = $store->saveSeries(self::seriesOf('s1'));
        $this->connection->executeStatement('CREATE TABLE written (member TEXT)');
        $this->connection->executeStatement('CREATE TRIGGER w1 AFTER INSERT ON tilttek_session_scheduler_player BEGIN INSERT INTO written VALUES (new.member); END');

        $kept = $store->saveSeries($kept);

        self::assertSame([], $this->connection->fetchFirstColumn('SELECT member FROM written'));

        $store->saveSeries(new Series('s1', 'camp', 'gm', $kept->start, $kept->rule, ['bob', 'ada'], version: $kept->version));

        self::assertSame(['bob', 'ada'], $store->series('s1')?->players);
    }

    public function testTheSeriesOfAMemberAreTheLatestCreatedFirst(): void
    {
        $store = $this->store();

        foreach ([['one', 'gm', ['ada']], ['two', 'ada', ['bob']], ['three', 'gm', ['bob']], ['four', 'gm', ['bob', 'ada']]] as [$id, $master, $players]) {
            $store->saveSeries(new Series($id, 'camp', $master, self::toronto('2027-03-05 19:00'), self::seriesOf('x')->rule, $players));
        }

        $ids = static fn (int $offset, int $limit): array => array_map(static fn (Series $series): string => $series->id, $store->seriesOf('ada', $offset, $limit));

        self::assertSame(['four', 'two', 'one'], $ids(0, 10));
        self::assertSame(['two'], $ids(1, 1));
        self::assertSame([3, 3, 0], [$store->countSeriesOf('ada'), $store->countSeriesOf('gm'), $store->countSeriesOf('nobody')]);
        self::assertSame([], $store->seriesOf('nobody', 0, 10));
    }

    public function testSeriesAreReadTogetherByTheirIdentifiers(): void
    {
        $store = $this->store();
        $one = $store->saveSeries(self::seriesOf('one'));
        $two = $store->saveSeries(self::seriesOf('two', 6));
        $store->saveSeries(self::seriesOf('three'));

        self::assertEquals(['one' => $one, 'two' => $two], $store->seriesNamed(['two', 'none', 'one']));
        self::assertSame([], $store->seriesNamed(['none']));
        self::assertSame([], $store->seriesNamed([]));
    }

    public function testTheSessionsOfAMemberAreThoseTheyPlayInOrRun(): void
    {
        $store = $this->store();
        $store->saveSeries(self::seriesOf('s1'));
        $store->saveAll([
            self::session('c', '2027-03-19'),
            self::session('a', '2027-03-05'),
            self::session('b', '2027-03-12')->withGameMaster('sub'),
            self::session('off', '2027-03-26')->withStatus(SessionStatus::Cancelled),
        ]);
        $from = self::toronto('2027-03-05 19:00');
        $ids = static fn (string $member, ?string $through = null, int $offset = 0, int $limit = 10): array => self::ids($store->sessionsOf($member, $from, null === $through ? null : self::toronto($through), $offset, $limit));

        self::assertSame([['a', 'b', 'c'], ['a', 'c'], ['b'], []], [$ids('ada'), $ids('gm'), $ids('sub'), $ids('nobody')]);
        self::assertSame([['a', 'b'], ['b'], ['a']], [$ids('ada', '2027-03-12 19:00'), $ids('ada', null, 1, 1), $ids('ada', '2027-03-12 18:59:59')]);
        self::assertSame([['b', 'c'], 2], [self::ids($store->sessionsOf('ada', $from->modify('+1 microsecond'), null, 0, 10)), $store->countSessionsOf('ada', $from->modify('+1 microsecond'), null)]);
        self::assertSame([3, 2, 1], [$store->countSessionsOf('ada', $from, null), $store->countSessionsOf('gm', $from, null), $store->countSessionsOf('ada', $from, $from)]);
    }

    public function testTheLastSessionsOfASeriesAreTheLatestFirst(): void
    {
        $store = $this->store();
        $store->saveSeries(self::seriesOf('s1'));
        $store->saveSeries(self::seriesOf('s2'));
        $store->saveAll([
            self::session('a', '2027-03-05'),
            self::session('b', '2027-03-05')->withStatus(SessionStatus::Cancelled),
            self::session('c', '2027-03-12'),
            self::session('d', '2027-03-19'),
            self::session('other', '2027-03-05', 's2'),
        ]);
        $before = self::toronto('2027-03-19 19:00');

        self::assertSame(['c', 'b', 'a'], self::ids($store->recent('s1', $before, 10)));
        self::assertSame(['c'], self::ids($store->recent('s1', $before, 1)));
        self::assertSame('d', self::ids($store->recent('s1', $before->modify('+1 microsecond'), 1))[0]);
    }

    public function testTheSessionsThatNameAMemberAreReadInTheOrderTheyWereKept(): void
    {
        $store = $this->store();
        $store->saveSeries(self::seriesOf('s1'));
        $store->saveAll([
            self::session('c', '2027-03-19')->withReply('ada', Reply::Absent)->withStatus(SessionStatus::Held),
            self::session('a', '2027-03-05')->withGameMaster('ada'),
            self::session('b', '2027-03-12')->withReply('bob', Reply::Coming),
        ]);

        self::assertSame(['c', 'a'], self::ids($store->sessionsNaming('ada', 0, 10)));
        self::assertSame(['a'], self::ids($store->sessionsNaming('ada', 1, 1)));
        self::assertSame([], $store->sessionsNaming('cleo', 0, 10));
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function outOfBounds(): iterable
    {
        yield 'no row' => [0, 0];
        yield 'before the first' => [-1, 1];
    }

    #[DataProvider('outOfBounds')]
    public function testAPageStartsAtTheFirstRowAndHoldsOne(int $offset, int $limit): void
    {
        $store = $this->store();
        $moment = self::toronto('2027-03-05');

        foreach ([
            static fn (): array => $store->seriesOf('ada', $offset, $limit),
            static fn (): array => $store->sessionsOf('ada', $moment, null, $offset, $limit),
            static fn (): array => $store->sessionsNaming('ada', $offset, $limit),
        ] as $read) {
            try {
                $read();
                self::fail('The page is read.');
            } catch (InvalidSchedule $refused) {
                self::assertSame('A store reads at least one row at once, from the first.', $refused->getMessage());
            }
        }
    }

    /**
     * @return iterable<string, array{class-string<DeadlockException|ForeignKeyConstraintViolationException|LockWaitTimeoutException>}>
     */
    public static function races(): iterable
    {
        yield 'a deadlock' => [DeadlockException::class];
        yield 'a lock held too long' => [LockWaitTimeoutException::class];
        yield 'a series deleted meanwhile' => [ForeignKeyConstraintViolationException::class];
    }

    /**
     * @param class-string<DeadlockException|ForeignKeyConstraintViolationException|LockWaitTimeoutException> $raised
     */
    #[DataProvider('races')]
    public function testWhatAnotherWriterCausesIsAConflict(string $raised): void
    {
        $connection = RivalConnection::sqlite();
        $store = new DbalSessionStore($connection);
        $store->saveSeries(self::seriesOf('s1'));
        $store->save(self::session('a', '2027-03-05'));

        $connection->rival = static fn (): never => throw new $raised(new DriverFailure(), null);

        self::assertConflict(static fn (): mixed => $store->save(self::session('a', '2027-03-05')->withVersion(5)));
        self::assertNull($connection->rival);
    }

    public function testAWriteTouchesItsOwnRowsOnly(): void
    {
        $store = $this->store();
        $one = $store->saveSeries(self::seriesOf('one'));
        $two = $store->saveSeries(self::seriesOf('two'));
        $first = $store->save(self::session('a', '2027-03-05', 'one')->withReply('ada', Reply::Coming)->withReply('bob', Reply::Coming));
        $second = $store->save(self::session('b', '2027-03-05', 'two')->withReply('ada', Reply::Coming)->withReply('bob', Reply::Coming));

        $store->saveSeries($one);
        $changed = $store->save(new Session($first->id, $first->series, $first->startsAt, $first->minutes, replies: ['ada' => Reply::Absent], version: $first->version));

        self::assertEquals([$two, $second, $changed], [$store->series('two'), $store->session('b'), $store->session('a')]);
        self::assertSame(['ada' => Reply::Absent], $store->session('a')?->replies);
    }

    public function testNoReminderIsDueWhenNoSeriesAsksForOne(): void
    {
        $store = $this->store();
        $store->saveSeries(self::seriesOf('s1'));

        $moment = self::toronto('2027-03-05');

        self::assertSame([], $store->toRemind($moment, $moment, 1));
    }
}
