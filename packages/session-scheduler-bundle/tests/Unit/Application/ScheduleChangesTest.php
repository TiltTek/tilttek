<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Application;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\SessionScheduler\Exception\ScheduleConflict;
use Tilttek\SessionScheduler\Exception\ScheduleRefused;
use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionScheduler;
use Tilttek\SessionScheduler\SessionStatus;
use Tilttek\SessionSchedulerBundle\Application\Contract\UnitOfWork;
use Tilttek\SessionSchedulerBundle\Application\DispatchedEvents;
use Tilttek\SessionSchedulerBundle\Application\ScheduleChanges;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalUnitOfWork;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Site;

#[CoversClass(ScheduleChanges::class)]
#[CoversClass(DbalUnitOfWork::class)]
#[CoversClass(DispatchedEvents::class)]
#[CoversClass(Atomic::class)]
final class ScheduleChangesTest extends TestCase
{
    public function testAChangeIsMadeAgainWhenSomebodyElseChangedTheSame(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$session] = $site->plan(weeks: 1);
        $attempts = 0;

        $kept = $site->changes->make(static function (SessionScheduler $scheduler) use ($site, $session, &$attempts): Session {
            $kept = $scheduler->confirm($session->id, 'ada');

            if (++$attempts < 5) {
                $site->store->save($session);
            }

            return $kept;
        });

        self::assertSame([5, Reply::Coming], [$attempts, $kept->reply('ada')]);
        self::assertSame(2, $site->store->session($session->id)?->version, 'the attempts undone left nothing');
        self::assertSame(['AttendanceConfirmed'], $site->listener->told(), 'the event of the attempt kept, once');
    }

    public function testAChangeIsGivenUpAfterFiveConflicts(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$session] = $site->plan(weeks: 1);
        $attempts = 0;

        try {
            $site->changes->make(static function (SessionScheduler $scheduler) use ($site, $session, &$attempts): void {
                ++$attempts;
                $scheduler->confirm($session->id, 'ada');
                $site->store->save($session);
            });
            self::fail('The change is kept.');
        } catch (ScheduleConflict) {
            self::assertSame(5, $attempts);
        }

        self::assertSame([], $site->listener->told());
        self::assertEquals($session, $site->store->session($session->id));
    }

    public function testAChangeOfAnOldPageIsRefused(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$session] = $site->plan(weeks: 1);
        $cancel = static fn (SessionScheduler $scheduler): Session => $scheduler->cancel($session->id, 'gm');
        $kept = $site->scheduler->confirm($session->id, 'ada');

        try {
            $site->changes->makeOn($session->id, $session->version, $cancel);
            self::fail('The change is kept.');
        } catch (ScheduleConflict) {
            self::assertEquals($kept, $site->store->session($session->id));
        }

        self::assertSame(SessionStatus::Cancelled, $site->changes->makeOn($session->id, $kept->version, $cancel)->status);
    }

    public function testAnotherFailureIsNotTriedAgain(): void
    {
        $site = Site::sqlite();
        $site->series();

        $attempts = 0;

        try {
            $site->changes->make(static function (SessionScheduler $scheduler) use ($site, &$attempts): void {
                ++$attempts;
                $scheduler->add('series', $site->clock->now()->modify('+1 day'), 'gm');
                $scheduler->add('series', $site->clock->now(), 'gm');
            });
            self::fail('The change is kept.');
        } catch (ScheduleRefused) {
            self::assertSame([1, []], [$attempts, $site->listener->told()]);
        }

        self::assertSame([], $site->reader->coming('gm', 0, 10));

        // The events of the failed work are forgotten, and the next ones go at once.
        $site->scheduler->add('series', $site->clock->now()->modify('+2 days'), 'gm');

        self::assertSame(['SessionPlanned'], $site->listener->told());
    }

    public function testThePostponementOfASeriesIsToldOnceItIsKeptWhole(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$session] = $site->plan();
        $starts = [];
        $site->listener->does = static function () use ($site, &$starts): void {
            $starts[] = $site->reader->coming('gm', 0, 1)[0]->session->startsAt->format('Y-m-d');
            self::assertFalse($site->connection->isTransactionActive());
        };

        $site->changes->make(static fn (SessionScheduler $scheduler): array => $scheduler->postpone($session->id, 7, 'gm'));

        self::assertSame(['2027-03-12', '2027-03-12', '2027-03-12'], $starts);
        self::assertSame(['SessionRescheduled', 'SessionRescheduled', 'SessionRescheduled'], $site->listener->told());
    }

    public function testAChangeInsideAnotherKeepsTheEventsUntilTheOuterOneIsDone(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$first, $second] = $site->plan(weeks: 2);

        $site->changes->make(static function (SessionScheduler $scheduler) use ($site, $first, $second): void {
            $scheduler->confirm($first->id, 'ada');
            $site->changes->make(static fn (SessionScheduler $scheduler): Session => $scheduler->confirm($second->id, 'ada'));
            self::assertSame([], $site->listener->events);
        });

        self::assertSame(['AttendanceConfirmed', 'AttendanceConfirmed'], $site->listener->told());
    }

    public function testAnUnitOfWorkMayBeTheApplicationsOwn(): void
    {
        $site = Site::sqlite();
        $unit = new class implements UnitOfWork {
            #[Override]
            public function run(callable $work): mixed
            {
                throw new RuntimeException('Down.');
            }
        };

        $this->expectExceptionMessageIsOrContains('Down.');

        new ScheduleChanges($site->scheduler, $unit, new DispatchedEvents($site->listener))->make(static fn (): int => 1);
    }
}
