<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionSchedulerBundle\Application\Contract\ReminderLedger;
use Tilttek\SessionSchedulerBundle\Application\Reminders;
use Tilttek\SessionSchedulerBundle\Application\SeriesSession;
use Tilttek\SessionSchedulerBundle\Application\SessionReminder;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalReminderLedger;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Site;

#[CoversClass(Reminders::class)]
#[CoversClass(SeriesSession::class)]
#[CoversClass(SessionReminder::class)]
#[CoversClass(DbalReminderLedger::class)]
final class RemindersTest extends TestCase
{
    public function testEachReminderGoesOnce(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$session] = $site->plan();
        $site->at('2027-03-04 18:59:59 America/Toronto');

        self::assertSame(0, $site->reminders->sendDue());

        $site->at('2027-03-04 19:00:00 America/Toronto');

        self::assertSame(3, $site->reminders->sendDue());
        self::assertEquals(new SessionReminder('gm', 'campaign', 'series', $session->id, $session->startsAt, $session->endsAt(), true), $site->sender->sent[0]);
        self::assertSame('America/Toronto', $site->sender->sent[1]->startsAt->getTimezone()->getName());
        self::assertFalse($site->sender->sent[1]->runs);
        self::assertSame(['ada', 'bob', 'gm'], $site->sender->members());
        self::assertSame(0, $site->reminders->sendDue());
        self::assertSame([], $site->sender->sent);
        self::assertSame([], $site->log->lines);
    }

    public function testAWorkerStoppedForADayLosesNoReminderOfASessionToCome(): void
    {
        $site = Site::sqlite();
        $site->series();
        $site->plan();
        $site->at('2027-03-05 18:59:59 America/Toronto');

        self::assertSame(3, $site->reminders->sendDue());

        $site->at('2027-03-12 19:00:00 America/Toronto');

        self::assertSame(0, $site->reminders->sendDue(), 'the session has started');
    }

    public function testTheLongestDelayIsWithinAPass(): void
    {
        $site = Site::sqlite();
        $site->series(reminder: Series::MAX_REMINDER);
        $site->plan(weeks: 1);
        $site->at('2027-03-05 18:59:59 America/Toronto');

        self::assertSame(3, $site->reminders->sendDue());
    }

    public function testASessionMovedIsRemindedAgain(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$session] = $site->plan(weeks: 1);
        $site->at('2027-03-04 20:00 America/Toronto');
        $site->reminders->sendDue();
        $site->sender->members();
        $site->scheduler->reschedule($session->id, $session->startsAt->modify('+2 hours'), 'gm');

        self::assertSame(0, $site->reminders->sendDue(), 'the reminder of the new start is not due yet');

        $site->at('2027-03-04 21:00 America/Toronto');

        self::assertSame(3, $site->reminders->sendDue());
    }

    public function testADelaySetLongerAfterwardsRemindsNobodyTwice(): void
    {
        $site = Site::sqlite();
        $site->series(reminder: 2);
        $site->plan(weeks: 1);
        $site->at('2027-03-05 17:30 America/Toronto');

        self::assertSame(3, $site->reminders->sendDue());

        $kept = $site->scheduler->series('series');
        $site->scheduler->changeSeries(new Series($kept->id, $kept->campaign, 'gm', $kept->start, $kept->rule, ['ada', 'bob', 'cleo'], $kept->minutes, 1, 24, 48, $kept->version), 'gm');
        $site->sender->members();

        $site->reminders->sendDue();

        self::assertSame(['cleo'], $site->sender->members());
    }

    public function testTheAbsentAndTheUsualGameMasterReplacedAreNotReminded(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$session] = $site->plan(weeks: 1);
        $site->scheduler->substitute($session->id, 'sub', 'gm');
        $site->scheduler->absent($session->id, 'ada');
        $site->at('2027-03-04 20:00 America/Toronto');

        self::assertSame([2, ['bob', 'sub']], [$site->reminders->sendDue(), $site->sender->members()]);
    }

    public function testWhatChangesDuringThePassIsReadAgain(): void
    {
        foreach ([
            'an absence' => [static fn (Site $site, string $session): mixed => $site->scheduler->absent($session, 'bob'), ['ada', 'gm']],
            'a session cancelled' => [static fn (Site $site, string $session): mixed => $site->scheduler->cancel($session, 'gm'), ['gm']],
            'a session moved' => [static fn (Site $site, string $session): mixed => $site->scheduler->reschedule($session, $site->clock->now()->modify('+9 days'), 'gm'), ['gm']],
            'a member gone' => [static fn (Site $site): mixed => $site->forgetter->forget('ada'), ['bob', 'gm']],
            'another pass' => [static function (Site $site, string $session): void {
                $site->ledger->claim($session, 'ada', $site->scheduler->session($session)->startsAt);
            }, ['bob', 'gm']],
        ] as $what => [$change, $reminded]) {
            $site = Site::sqlite();
            $site->series();
            [$session] = $site->plan(weeks: 1);
            $site->at('2027-03-04 20:00 America/Toronto');
            $site->sender->before = static function (SessionReminder $reminder) use ($site, $session, $change): void {
                $site->sender->before = null;
                $change($site, $session->id);
            };

            self::assertSame(\count($reminded), $site->reminders->sendDue(), $what);
            self::assertSame($reminded, $site->sender->members(), $what);
        }
    }

    public function testAReminderThatFailsIsLoggedAndTriedAgain(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$session] = $site->plan(weeks: 1);
        $site->at('2027-03-04 20:00 America/Toronto');
        $failure = new RuntimeException('Down.');
        $site->sender->before = static fn (SessionReminder $reminder): mixed => 'ada' === $reminder->member ? throw $failure : null;

        self::assertSame([2, ['bob', 'gm']], [$site->reminders->sendDue(), $site->sender->members()]);
        self::assertSame([['A reminder of the session {session} did not go; the next pass tries again.', ['session' => $session->id, 'exception' => $failure]]], $site->log->lines);

        $site->sender->before = null;

        self::assertSame([1, ['ada']], [$site->reminders->sendDue(), $site->sender->members()]);

        $site->sender->before = static fn (): never => throw $failure;
        $site->scheduler->reschedule($session->id, $session->startsAt->modify('-1 hour'), 'gm');

        self::assertSame(0, new Reminders($site->scheduler, $site->ledger, $site->sender, $site->clock)->sendDue());
    }

    public function testTheRemindersOfThePastAreForgotten(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$session] = $site->plan(weeks: 1);
        $site->at('2027-03-04 20:00 America/Toronto');
        $site->reminders->sendDue();

        self::assertCount(3, $site->ledger->reminded($session->id, $session->startsAt));

        $site->at('2027-03-05 19:00:00 America/Toronto');
        $site->reminders->sendDue();

        self::assertCount(3, $site->ledger->reminded($session->id, $session->startsAt));

        $site->at('2027-03-05 19:00:01 America/Toronto');
        $site->reminders->sendDue();

        self::assertSame([], $site->ledger->reminded($session->id, $session->startsAt));
    }

    public function testMoreThanAPageIsReminded(): void
    {
        $site = Site::sqlite();
        $site->connection->transactional(static function () use ($site): void {
            for ($number = 0; $number < 11; ++$number) {
                $series = $site->series('s'.$number, players: []);
                $site->store->saveAll(array_map(static fn (int $minute): Session => new Session($series->id.':'.$minute, $series->id, $series->start->modify('+'.$minute.' minutes'), 60), range(0, 99)));
            }
        });
        $site->at('2027-03-05 18:30 America/Toronto');

        self::assertSame(1100, $site->reminders->sendDue());
    }

    public function testTheLedgerKnowsTheSessionsKeptOnly(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$session] = $site->plan(weeks: 1);
        $start = $session->startsAt;

        self::assertFalse($site->ledger->claim('gone', 'ada', $start));
        self::assertSame([], $site->ledger->reminded('gone', $start));

        $site->ledger->release('gone', 'ada', $start);

        self::assertTrue($site->ledger->claim($session->id, 'ada', $start));
        self::assertFalse($site->ledger->claim($session->id, 'ada', $start));
        self::assertTrue($site->ledger->claim($session->id, 'ada', $start->modify('+1 second')));
        self::assertTrue($site->ledger->claim($session->id, 'bob', $start));

        $site->ledger->release($session->id, 'ada', $start);

        self::assertSame(['bob'], $site->ledger->reminded($session->id, $start));

        $site->ledger->forget('ada');

        self::assertSame([], $site->ledger->reminded($session->id, $start->modify('+1 second')));
    }

    public function testTheMembersRemindedAreNotTriedAgain(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$session] = $site->plan();
        $ledger = $this->createMock(ReminderLedger::class);
        $ledger->method('reminded')->willReturn(['gm', 'bob']);
        $ledger->expects(self::once())->method('claim')->with($session->id, 'ada')->willReturn(true);
        $site->at('2027-03-04 20:00 America/Toronto');

        self::assertSame(1, new Reminders($site->scheduler, $ledger, $site->sender, $site->clock)->sendDue());
        self::assertSame(['ada'], $site->sender->members());
    }
}
