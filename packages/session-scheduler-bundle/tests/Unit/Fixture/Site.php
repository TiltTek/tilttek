<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Phil\Recurrence\RecurrenceRule;
use Symfony\Component\Clock\MockClock;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionScheduler;
use Tilttek\SessionSchedulerBundle\Application\CalendarFeeds;
use Tilttek\SessionSchedulerBundle\Application\DispatchedEvents;
use Tilttek\SessionSchedulerBundle\Application\MemberForgetter;
use Tilttek\SessionSchedulerBundle\Application\Reminders;
use Tilttek\SessionSchedulerBundle\Application\ScheduleChanges;
use Tilttek\SessionSchedulerBundle\Application\ScheduleReader;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalFeedStore;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalReminderLedger;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalSessionStore;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalUnitOfWork;

/**
 * The services of the bundle on one database, as the container wires them, at noon in Montréal on 1 March 2027.
 */
final readonly class Site
{
    public MockClock $clock;

    public DbalSessionStore $store;

    public DbalReminderLedger $ledger;

    public Listener $listener;

    public Log $log;

    public Sender $sender;

    public SessionScheduler $scheduler;

    public ScheduleChanges $changes;

    public ScheduleReader $reader;

    public CalendarFeeds $feeds;

    public Reminders $reminders;

    public MemberForgetter $forgetter;

    public function __construct(
        public Connection $connection,
    ) {
        $this->clock = new MockClock('2027-03-01 17:00:00 UTC');
        $this->store = new DbalSessionStore($connection);
        $this->ledger = new DbalReminderLedger($connection);
        $this->listener = new Listener();
        $this->log = new Log();
        $this->sender = new Sender();
        $events = new DispatchedEvents($this->listener, $this->log);
        $this->scheduler = new SessionScheduler($this->store, $this->clock, $events);
        $this->changes = new ScheduleChanges($this->scheduler, new DbalUnitOfWork($connection), $events);
        $this->reader = new ScheduleReader($this->store, $this->store, $this->clock);
        $feeds = new DbalFeedStore($connection);
        $this->feeds = new CalendarFeeds($feeds, $this->clock);
        $this->reminders = new Reminders($this->scheduler, $this->ledger, $this->sender, $this->clock, $this->log);
        $this->forgetter = new MemberForgetter($this->changes, $this->store, $this->store, $this->ledger, $feeds);
    }

    public static function sqlite(): self
    {
        return new self(Database::sqlite());
    }

    /**
     * A series every Friday at 19:00 in Montréal, from 5 March 2027.
     *
     * @param list<string> $players
     */
    public function series(string $id = 'series', string $gameMaster = 'gm', array $players = ['ada', 'bob'], int $quorum = 1, ?int $reminder = 24): Series
    {
        $series = $this->scheduler->createSeries(new Series($id, 'campaign', $gameMaster, new DateTimeImmutable('2027-03-05 19:00', new DateTimeZone('America/Toronto')), RecurrenceRule::parse('FREQ=WEEKLY'), $players, 180, $quorum, 24, $reminder));
        $this->listener->told();

        return $series;
    }

    /**
     * The sessions of the first so many weeks of a series.
     *
     * @return list<Session>
     */
    public function plan(string $series = 'series', int $weeks = 3): array
    {
        $kept = $this->scheduler->series($series);
        $planned = $this->scheduler->plan($series, $kept->start->modify(\sprintf('+%d days', 7 * $weeks - 1)), $kept->gameMaster);
        $this->listener->told();

        return $planned;
    }

    public function at(string $moment): void
    {
        $this->clock->modify('@'.new DateTimeImmutable($moment)->getTimestamp());
    }
}
