<?php

declare(strict_types=1);

namespace Tilttek\CheckInRewards\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Entry;
use Tilttek\CheckInRewards\AttendanceCriterion;
use Tilttek\CheckInRewards\Tests\Unit\Fixture\Door;
use Tilttek\Quests\Contribution;
use Tilttek\Quests\Progress\ProgressCalculator;
use Tilttek\Quests\Quest;
use Tilttek\Quests\QuestReader;

/**
 * The admissions as an offline desk may hand them, in any order, read by a quest open for a time.
 */
#[CoversClass(AttendanceCriterion::class)]
final class AttendanceOrderTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function windows(): iterable
    {
        yield 'opens between the two visits' => ['2027-03-05 06:00:00 UTC', '2027-03-06 00:00:00 UTC'];
        yield 'closes between the two visits' => ['2027-03-05 00:00:00 UTC', '2027-03-05 06:00:00 UTC'];
    }

    #[DataProvider('windows')]
    public function testAPeriodCountsTheSameWhateverTheOrderTheScansArriveIn(string $opens, string $closes): void
    {
        $quest = $this->quest(AttendanceCriterion::distinctPlaces(1));
        $early = '2027-03-05 05:30:00 UTC';
        $late = '2027-03-05 06:30:00 UTC';

        foreach ([[$early, $late], [$late, $early]] as $order) {
            $door = new Door();

            foreach ($order as $scannedAt) {
                $door->scan('44', 'con.stage.hall', $scannedAt);
            }

            self::assertTrue($this->isDone($quest, $this->recorded($door), $opens, $closes));
        }
    }

    public function testACancelledAdmissionLeavesTheOthers(): void
    {
        $door = new Door();
        $door->scan('44', 'con.stage.hall', '2027-03-05 05:30:00 UTC', 'first');
        $door->scan('44', 'con.stage.hall', '2027-03-05 06:30:00 UTC', 'second');
        $door->scan('44', 'con.stage.hall', '2027-03-05 06:30:00 UTC', 'second');
        $door->journal->cancel('check-in:first');

        self::assertTrue($this->isDone($this->quest(AttendanceCriterion::distinctPlaces(1)), $this->recorded($door)));
        $door->journal->cancel('check-in:second');
        self::assertFalse($this->isDone($this->quest(AttendanceCriterion::distinctPlaces(1)), $this->recorded($door)));
    }

    public function testTheWeeksAreTheEventsTimezone(): void
    {
        // Sunday evening and Monday morning in Montreal, both on Monday in UTC.
        $door = new Door(new DateTimeZone('America/Montreal'), '2027-03-09 00:00:00 UTC');
        $door->scan('44', 'shop', '2027-03-08 03:59:00 UTC');
        $door->scan('44', 'shop', '2027-03-08 15:00:00 UTC');

        self::assertTrue($this->isDone($this->quest(AttendanceCriterion::weeks(2)), $this->recorded($door)));
        self::assertFalse($this->isDone($this->quest(AttendanceCriterion::weeks(3)), $this->recorded($door)));
    }

    public function testAPlaceSeenAtTwoEventsIsOnePlaceWithoutAnEvent(): void
    {
        $visits = [$this->admission('a', '05:30', 'hall', 'event:con'), $this->admission('b', '06:30', 'hall', 'event:fest')];

        self::assertFalse($this->isDone($this->quest(AttendanceCriterion::distinctPlaces(2)), $visits));
        self::assertTrue($this->isDone($this->quest(AttendanceCriterion::distinctPlaces(2)), [...$visits, $this->admission('c', '07:30', 'garden')]));
        self::assertTrue($this->isDone($this->quest(AttendanceCriterion::sessions(2)), $visits));
    }

    public function testAnAdmissionWithoutAPlaceDiscoversNone(): void
    {
        self::assertFalse($this->isDone($this->quest(AttendanceCriterion::distinctPlaces(1)), [$this->admission('a', '05:30', null)]));
        self::assertTrue($this->isDone($this->quest(AttendanceCriterion::sessions(1)), [$this->admission('a', '05:30', null, null)]));
    }

    /**
     * @return list<Activity>
     */
    private function recorded(Door $door): array
    {
        $entries = array_filter($door->journal->read(0, 100), static fn (Entry $entry): bool => !$entry->isCancellation() && !$door->journal->isCancelled($entry->activity->key));

        return array_values(array_map(static fn (Entry $entry): Activity => $entry->activity, $entries));
    }

    private function quest(AttendanceCriterion $criterion): Quest
    {
        return new QuestReader()->read('q', ['steps' => [$criterion->toQuestStep('step')]]);
    }

    /**
     * @param list<Activity> $activities
     */
    private function isDone(Quest $quest, array $activities, string $opens = '2027-03-01', string $closes = '2027-04-01'): bool
    {
        $contributions = [];

        foreach ($activities as $activity) {
            foreach ($quest->stepsAccepting($activity) as $step) {
                if ($activity->occurredAt >= new DateTimeImmutable($opens) && $activity->occurredAt < new DateTimeImmutable($closes)) {
                    $contributions[] = new Contribution($quest->code, $step->code, $activity->member, $activity->key->value, 1, $activity->occurredAt, $step->by?->mark($activity));
                }
            }
        }

        return ProgressCalculator::calculate($quest, $contributions)->steps[0]->isDone();
    }

    private function admission(string $key, string $time, ?string $place, ?string $event = 'event:con'): Activity
    {
        return Activity::of($key, 'member:44', 'attendance.recorded', new DateTimeImmutable('2027-03-05 '.$time.':00 UTC'), 'session:opening', context: array_filter(['event' => $event, 'place' => $place, 'day' => '2027-03-05'], static fn (?string $value): bool => null !== $value));
    }
}
