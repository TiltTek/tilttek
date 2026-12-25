<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Infrastructure\Doctrine;

use DateTimeImmutable;
use DateTimeZone;
use Phil\Recurrence\RecurrenceRule;
use PHPUnit\Framework\TestCase;
use Tilttek\SessionScheduler\Contract\SessionStore;
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Exception\ScheduleConflict;
use Tilttek\SessionScheduler\ReminderCursor;
use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionQuery;
use Tilttek\SessionScheduler\SessionStatus;

/**
 * The contract of a store of the library: what the stores of the database do, and the one in memory with them.
 */
abstract class SessionStoreTestCase extends TestCase
{
    abstract protected function store(): SessionStore;

    public function testASeriesIsReadAsItWasKept(): void
    {
        $store = $this->store();

        self::assertNull($store->series('s1'));

        $series = new Series('s1', 'camp', 'gm', self::toronto('2027-03-05 19:00'), RecurrenceRule::parse('FREQ=MONTHLY;INTERVAL=2;UNTIL=20271231;BYDAY=2FR'), ['zoe', 'ada', 'bob'], 95, 2, 48, 12);
        $kept = $store->saveSeries($series);

        self::assertEquals($series->withVersion(1), $kept);
        self::assertEquals($kept, $store->series('s1'));

        $changed = new Series('s1', 'camp', 'ada', new DateTimeImmutable('2027-03-06 08:00:30+02:00'), RecurrenceRule::parse('FREQ=WEEKLY'), ['zoe', 'gm'], 60, 1, 0, null, 1);

        self::assertEquals($changed->withVersion(2), $store->saveSeries($changed));
        self::assertEquals($changed->withVersion(2), $store->series('s1'));
        self::assertSame('2027-03-06T08:00:30+02:00 +02:00', $this->kept($store, 's1')->start->format('c e'));
    }

    public function testASessionIsReadAsItWasKept(): void
    {
        $store = $this->store();
        $store->saveSeries(self::seriesOf('s1'));

        self::assertNull($store->session('a'));

        $session = new Session('a', 's1', self::toronto('2027-03-06 20:00'), 95, self::toronto('2027-03-05 19:00'), true, SessionStatus::Planned, 'sub', ['ada' => Reply::Coming, 'bob' => Reply::AbsentLate]);

        self::assertEquals($session->withVersion(1), $store->save($session));
        self::assertEquals($session->withVersion(1), $store->session('a'));

        $changed = new Session('a', 's1', self::toronto('2027-03-07 20:00'), 60, null, false, SessionStatus::Held, null, ['bob' => Reply::Absent, 'cleo' => Reply::Coming], 1);

        self::assertEquals($changed->withVersion(2), $store->save($changed));
        self::assertEquals($changed->withVersion(2), $store->session('a'));
    }

    public function testAStaleOrRepeatedWriteIsRefused(): void
    {
        $store = $this->store();
        $series = $store->saveSeries(self::seriesOf('s1'));
        $session = $store->save(self::session('a', '2027-03-05'));

        foreach ([
            static fn (): Series => $store->saveSeries(self::seriesOf('s1')),
            static fn (): Series => $store->saveSeries($series->withVersion(2)),
            static fn (): Series => $store->saveSeries(self::seriesOf('s2')->withVersion(1)),
            static fn (): Session => $store->save(self::session('a', '2027-03-12')),
            static fn (): Session => $store->save($session->withVersion(2)),
            static fn (): Session => $store->save(self::session('b', '2027-03-12')->withVersion(1)),
        ] as $write) {
            self::assertConflict($write);
        }

        self::assertEquals([$series, $session, null, null], [$store->series('s1'), $store->session('a'), $store->series('s2'), $store->session('b')]);
    }

    public function testSessionsAreKeptTogetherOrNoneIs(): void
    {
        $store = $this->store();
        $store->saveSeries(self::seriesOf('s1'));

        self::assertSame([], $store->saveAll([]));

        $kept = $store->saveAll([self::session('b', '2027-03-12'), self::session('a', '2027-03-05')->withReply('ada', Reply::Coming)]);

        self::assertSame([['b', 1], ['a', 1]], array_map(static fn (Session $session): array => [$session->id, $session->version], $kept));

        self::assertConflict(static fn (): array => $store->saveAll([$kept[1]->withReply('ada', Reply::Absent), $kept[0]->withVersion(3)]));
        self::assertEquals($kept, [$store->session('b'), $store->session('a')]);
    }

    public function testASeriesIsKeptWithTheSessionsItsChangeTouchesOrNothingIs(): void
    {
        $store = $this->store();
        $series = $store->saveSeries(self::seriesOf('s1'), [self::session('a', '2027-03-05')->withReply('ada', Reply::Coming)]);
        $session = $store->session('a');

        self::assertSame(1, $session?->version);

        $alone = new Series('s1', 'camp', 'gm', $series->start, $series->rule, ['bob'], version: 1);

        self::assertConflict(static fn (): Series => $store->saveSeries($alone, [$session->withRepliesOf()->withVersion(2)]));
        self::assertConflict(static fn (): Series => $store->saveSeries($alone->withVersion(2), [$session->withRepliesOf()]));
        self::assertEquals([$series, $session], [$store->series('s1'), $store->session('a')]);

        $store->saveSeries($alone, [$session->withRepliesOf()]);

        self::assertSame([['bob'], []], [$store->series('s1')?->players, $store->session('a')?->replies]);
    }

    public function testSessionsAreReadEarliestFirstThenByIdentifier(): void
    {
        $store = $this->store();
        $store->saveSeries(self::seriesOf('s1'));
        $store->saveSeries(self::seriesOf('s2'));
        $store->saveAll([
            self::session('c', '2027-03-12'),
            self::session('b', '2027-03-05'),
            self::session('B', '2027-03-05')->withStatus(SessionStatus::Cancelled),
            self::session('a', '2027-03-05'),
            self::session('d', '2027-03-19', 's2'),
        ]);
        $fifth = self::toronto('2027-03-05 19:00');

        self::assertSame(['B', 'a', 'b', 'c', 'd'], self::ids($store->sessions(new SessionQuery(), 10)));
        self::assertSame(['B', 'a'], self::ids($store->sessions(new SessionQuery(), 2)));
        self::assertSame(['B', 'a', 'b', 'c'], self::ids($store->sessions(SessionQuery::ofSeries('s1'), 10)));
        self::assertSame(['a', 'b', 'c'], self::ids($store->sessions(SessionQuery::ofSeries('s1', null, null, SessionStatus::Planned), 10)));
        self::assertSame(['B', 'a', 'b'], self::ids($store->sessions(SessionQuery::ofSeries('s1', $fifth, $fifth), 10)));
        self::assertSame(['c'], self::ids($store->sessions(SessionQuery::ofSeries('s1', $fifth->modify('+1 microsecond')), 10)));
        self::assertSame([], self::ids($store->sessions(SessionQuery::ofSeries('s1', null, $fifth->modify('-1 microsecond')), 10)));
        self::assertSame(['b', 'c', 'd'], self::ids($store->sessions(new SessionQuery()->after($fifth, 'a'), 10)));
        self::assertSame(['c'], self::ids($store->sessions(SessionQuery::ofSeries('s1')->after($fifth, 'b'), 10)));
        self::assertSame([], self::ids($store->sessions(SessionQuery::ofSeries('none'), 10)));
    }

    public function testTheSessionsToRemindAreThoseWhoseReminderIsDueInTheWindow(): void
    {
        $store = $this->store();

        self::assertSame([], self::ids($store->toRemind(self::toronto('2027-03-01 00:00'), self::toronto('2027-04-01 00:00'), 10)));

        $store->saveSeries(self::seriesOf('s1', 6));
        $store->saveSeries(self::seriesOf('s2'));
        $store->saveSeries(self::seriesOf('s3', 48));
        $store->saveAll([
            self::session('b', '2027-03-05'),
            self::session('a', '2027-03-05'),
            self::session('c', '2027-03-06'),
            self::session('held', '2027-03-05')->withStatus(SessionStatus::Held),
            self::session('quiet', '2027-03-05', 's2'),
            self::session('early', '2027-03-07', 's3'),
        ]);
        $after = self::toronto('2027-03-05 12:00');
        $through = self::toronto('2027-03-05 13:00');
        $next = self::toronto('2027-03-06 13:00');
        $start = self::toronto('2027-03-05 19:00');

        self::assertSame(['a', 'b'], self::ids($store->toRemind($after, $through, 10)));
        self::assertSame(['a'], self::ids($store->toRemind($after, $through, 1)));
        self::assertSame(['b'], self::ids($store->toRemind($after, $through, 10, new ReminderCursor($start, 'a'))));
        self::assertSame([], self::ids($store->toRemind($after, $through->modify('-1 second'), 10)));
        self::assertSame([], self::ids($store->toRemind($through, $through->modify('+1 hour'), 10)));
        self::assertSame(['a', 'b', 'c', 'early'], self::ids($store->toRemind($after, $next, 10)));
        self::assertSame(['c', 'early'], self::ids($store->toRemind($after, $next, 10, new ReminderCursor($start, 'b'))));
    }

    public function testComingCountsThePlannedSessionsToComeOfThoseWhoStillTakePart(): void
    {
        $store = $this->store();
        $store->saveSeries(self::seriesOf('s1'));
        $store->saveAll([
            self::session('a', '2027-03-05')->withReply('ada', Reply::Coming)->withReply('gm', Reply::Coming)->withReply('former', Reply::Coming),
            self::session('b', '2027-03-12')->withReply('ada', Reply::Coming)->withGameMaster('sub')->withReply('sub', Reply::Coming)->withReply('gm', Reply::Coming),
            self::session('c', '2027-03-19')->withReply('ada', Reply::Absent),
            self::session('d', '2027-03-26')->withReply('ada', Reply::Coming)->withStatus(SessionStatus::Cancelled),
        ]);
        $count = static fn (string $member, string $after): int => $store->countComing($member, self::toronto($after));

        self::assertSame([2, 1, 0], [$count('ada', '2027-03-01'), $count('ada', '2027-03-05 19:00'), $count('ada', '2027-03-12 19:00')]);
        self::assertSame([1, 1, 0, 0], [$count('gm', '2027-03-01'), $count('sub', '2027-03-01'), $count('former', '2027-03-01'), $count('bob', '2027-03-01')]);
    }

    public function testAReadTakesAtLeastOneSession(): void
    {
        $store = $this->store();
        $moment = self::toronto('2027-03-05');
        $reads = [
            static fn (): iterable => $store->sessions(new SessionQuery(), 0),
            static fn (): iterable => $store->toRemind($moment, $moment, 0),
        ];

        foreach ([null, self::seriesOf('s1', 6)] as $series) {
            if ($series instanceof Series) {
                $store->saveSeries($series);
            }

            foreach ($reads as $read) {
                self::assertRefused('', static fn (): array => self::ids($read()));
            }
        }
    }

    private function kept(SessionStore $store, string $series): Series
    {
        return $store->series($series) ?? self::fail('The series is kept.');
    }

    /**
     * @param callable(): mixed $work
     */
    protected static function assertRefused(string $message, callable $work): void
    {
        try {
            $work();
            self::fail('Nothing was refused.');
        } catch (InvalidSchedule $invalidSchedule) {
            self::assertStringContainsString($message, $invalidSchedule->getMessage());
        }
    }

    /**
     * @param callable(): mixed $write
     */
    protected static function assertConflict(callable $write): void
    {
        try {
            $write();
        } catch (ScheduleConflict) {
            self::assertTrue(true);

            return;
        }

        self::fail('The write is kept.');
    }

    protected static function toronto(string $moment): DateTimeImmutable
    {
        return new DateTimeImmutable($moment, new DateTimeZone('America/Toronto'));
    }

    protected static function seriesOf(string $id, ?int $reminder = null): Series
    {
        return new Series($id, 'camp', 'gm', self::toronto('2027-03-05 19:00'), RecurrenceRule::parse('FREQ=WEEKLY'), ['ada', 'bob'], reminder: $reminder);
    }

    protected static function session(string $id, string $day, string $series = 's1'): Session
    {
        return new Session($id, $series, self::toronto($day.' 19:00'), 60);
    }

    /**
     * @param iterable<Session> $sessions
     *
     * @return list<string>
     */
    protected static function ids(iterable $sessions): array
    {
        $ids = [];

        foreach ($sessions as $session) {
            $ids[] = $session->id;
        }

        return $ids;
    }
}
