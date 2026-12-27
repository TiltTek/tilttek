<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Fixture;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Phil\ProposalReview\Criterion;
use Psr\Log\LoggerInterface;
use SplFileInfo;
use Symfony\Component\Clock\MockClock;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\Jury;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContest\Status;
use Tilttek\CosplayContestBundle\Application\Announcements;
use Tilttek\CosplayContestBundle\Application\Ceremony;
use Tilttek\CosplayContestBundle\Application\JuryRoom;
use Tilttek\CosplayContestBundle\Application\PublicPoll;
use Tilttek\CosplayContestBundle\Application\Registry;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Application\Stage;
use Tilttek\CosplayContestBundle\Application\Timetable;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\DbalShowStore;

/**
 * The services of the bundle on one connection, during the registrations: the judging and the vote of "gala" are on
 * June 2.
 */
final readonly class Site
{
    public DbalShowStore $shows;

    public MockClock $clock;

    public Listener $listener;

    public Music $music;

    public Badges $badges;

    public Registry $registry;

    public Stage $stage;

    public JuryRoom $jury;

    public PublicPoll $poll;

    public Ceremony $ceremony;

    public function __construct(Connection $connection, ?LoggerInterface $logger = null, string $secret = 'secret')
    {
        $this->shows = new DbalShowStore($connection);
        $this->clock = new MockClock('2026-05-01 12:00:00', 'UTC');
        $this->listener = new Listener();
        $this->music = new Music();
        $this->badges = new Badges();
        $events = new Announcements($this->listener, $logger);
        $this->registry = new Registry($this->shows, $this->clock, $events, $this->music);
        $this->stage = new Stage($this->shows, $events);
        $this->jury = new JuryRoom($this->shows, $this->clock);
        $this->poll = new PublicPoll($this->shows, $this->clock, $secret, $this->badges);
        $this->ceremony = new Ceremony($this->shows, $this->jury, $this->poll, $this->clock, $events);
    }

    /**
     * @param list<Division>|null $divisions
     */
    public static function contest(string $id = 'gala', ?array $divisions = null, int $perPerson = 1): Contest
    {
        return new Contest($id, 'Gala', $divisions ?? [new Division('solo', 'Solo', 2), new Division('42', 'Group')], new DateTimeImmutable('2026-04-01 UTC'), new DateTimeImmutable('2026-06-01 UTC'), $perPerson);
    }

    public static function timetable(): Timetable
    {
        $at = static fn (string $time): DateTimeImmutable => new DateTimeImmutable('2026-06-02 '.$time, new DateTimeZone('UTC'));

        return new Timetable($at('15:00'), $at('10:00'), $at('12:00'), $at('10:00'), $at('14:00'));
    }

    public function open(?Contest $contest = null, ?Timetable $timetable = null, bool $published = true): void
    {
        $this->shows->create(new Show(Registrations::of($contest ?? self::contest()), $timetable ?? self::timetable(), $published));
    }

    /**
     * @param list<string>|null $people "ada" by default, as who registers
     */
    public function enter(string $id, string $member = 'ada', string $division = '42', ?array $people = null, ?SplFileInfo $music = null, string $contest = 'gala'): Status
    {
        return $this->registry->register($contest, self::entry($id, $division, $people ?? [$member]), $member, $music);
    }

    /**
     * @param list<string> $people
     */
    public static function entry(string $id, string $division = '42', array $people = ['ada'], PhotoConsent $photos = PhotoConsent::None, bool $minor = false, bool $guardian = false): Entry
    {
        return Entry::restore($id, $division, $people, 'Character '.$id, 'Work', 60, null, $photos, $minor, $guardian);
    }

    public function judging(): void
    {
        $this->clock->modify('2026-06-02 11:00:00 UTC');
    }

    public function over(): void
    {
        $this->clock->modify('2026-06-02 14:00:00 UTC');
    }

    /**
     * The same score for each criterion of the grid.
     *
     * @return array<string, int>
     */
    public static function grid(int $score): array
    {
        return array_fill_keys(array_map(static fn (Criterion $criterion): string => $criterion->id, Jury::criteria()), $score);
    }

    /**
     * @phpstan-impure
     */
    public function show(string $contest = 'gala'): Show
    {
        return $this->shows->get($contest);
    }

    /**
     * The entries kept with their status, in order.
     *
     * @phpstan-impure
     *
     * @return array<string, string>
     */
    public function statuses(string $contest = 'gala'): array
    {
        $registrations = $this->show($contest)->registrations;
        $statuses = [];

        foreach ($registrations->all() as $entry) {
            $statuses[$entry->id] = $registrations->statusOf($entry->id)->value;
        }

        return $statuses;
    }
}
