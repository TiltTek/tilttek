<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\WeeklySlot;

#[CoversClass(Availability::class)]
#[UsesClass(WeeklySlot::class)]
#[UsesClass(InvalidPost::class)]
final class AvailabilityTest extends TestCase
{
    private DateTimeImmutable $december;

    #[Override]
    protected function setUp(): void
    {
        $this->december = new DateTimeImmutable('2026-12-09T12:00:00Z');
    }

    public function testAnAvailabilityKeepsItsTimeZoneAndSlots(): void
    {
        $slot = WeeklySlot::on(4, '19:00', '23:00');
        $availability = Availability::in(new DateTimeZone('America/Toronto'), [$slot]);

        self::assertSame('America/Toronto', $availability->timeZone->getName());
        self::assertSame([$slot], $availability->slots);
        self::assertSame(10_080, Availability::MINUTES_PER_WEEK);
        self::assertSame(28, Availability::MAX_SLOTS);
    }

    public function testAnAvailabilityHasOneToTwentyEightSlots(): void
    {
        $slots = array_fill(0, 28, WeeklySlot::on(1, '10:00', '11:00'));

        self::assertCount(28, Availability::in(new DateTimeZone('UTC'), $slots)->slots);

        foreach ([[], [...$slots, WeeklySlot::on(2, '10:00', '11:00')]] as $wrong) {
            try {
                Availability::in(new DateTimeZone('UTC'), $wrong);
                self::fail('An availability out of bounds was made.');
            } catch (InvalidPost $invalidPost) {
                self::assertSame('An availability has 1 to 28 slots.', $invalidPost->getMessage());
            }
        }
    }

    public function testTwoTimeZonesAreComparedInUtc(): void
    {
        $montreal = $this->in('America/Toronto', WeeklySlot::on(4, '19:00', '23:00'));
        $paris = $this->in('Europe/Paris', WeeklySlot::on(5, '01:00', '06:00'));

        self::assertSame(240, $montreal->overlapWith($paris, $this->december));
        self::assertSame(240, $paris->overlapWith($montreal, $this->december));
    }

    public function testSlotsThatDoNotMeetShareNothing(): void
    {
        $evening = $this->in('UTC', WeeklySlot::on(4, '19:00', '23:00'));
        $morning = $this->in('UTC', WeeklySlot::on(4, '08:00', '12:00'));
        $nextDay = $this->in('UTC', WeeklySlot::on(5, '19:00', '23:00'));

        self::assertSame(0, $evening->overlapWith($morning, $this->december));
        self::assertSame(0, $evening->overlapWith($nextDay, $this->december));
    }

    public function testASlotCarriedBeforeMondayMidnightWrapsToSundayAndIsCutAtTheEndOfTheWeek(): void
    {
        $tokyo = $this->in('Asia/Tokyo', WeeklySlot::on(1, '05:00', '10:00'));
        $utc = $this->in('UTC', WeeklySlot::on(7, '21:00', '24:00'), WeeklySlot::on(1, '00:00', '00:30'), WeeklySlot::on(1, '02:00', '03:00'));

        self::assertSame(210, $tokyo->overlapWith($utc, $this->december));
        self::assertSame(210, $utc->overlapWith($tokyo, $this->december));
        self::assertSame(300, $tokyo->overlapWith($tokyo, $this->december));
    }

    public function testASlotCarriedPastSundayMidnightWrapsToMonday(): void
    {
        $montreal = $this->in('America/Toronto', WeeklySlot::on(7, '20:00', '24:00'));
        $utc = $this->in('UTC', WeeklySlot::on(1, '02:00', '03:00'), WeeklySlot::on(7, '23:00', '24:00'));

        self::assertSame(60, $montreal->overlapWith($utc, $this->december));
    }

    public function testTheOffsetIsTheOneOfTheWeekAsked(): void
    {
        $toronto = $this->in('America/Toronto', WeeklySlot::on(6, '18:00', '20:00'));
        $london = $this->in('Europe/London', WeeklySlot::on(6, '22:00', '23:00'));

        self::assertSame(0, $toronto->overlapWith($london, $this->december));
        self::assertSame(60, $toronto->overlapWith($london, new DateTimeImmutable('2026-03-20T12:00:00Z')));
    }

    public function testAHalfHourOffsetIsKept(): void
    {
        $offset = $this->in('+05:30', WeeklySlot::on(1, '06:00', '07:00'));
        $utc = $this->in('UTC', WeeklySlot::on(1, '00:00', '01:00'));

        self::assertSame(30, $offset->overlapWith($utc, $this->december));
    }

    public function testAMinuteCoveredTwiceCountsOnce(): void
    {
        $twice = $this->in('UTC', WeeklySlot::on(2, '10:00', '12:00'), WeeklySlot::on(2, '11:00', '13:00'), WeeklySlot::on(2, '10:00', '12:00'));
        $inside = $this->in('UTC', WeeklySlot::on(2, '10:00', '14:00'), WeeklySlot::on(2, '11:00', '12:00'));
        $wide = $this->in('UTC', WeeklySlot::on(2, '09:00', '15:00'));

        self::assertSame(180, $twice->overlapWith($wide, $this->december));
        self::assertSame(240, $inside->overlapWith($wide, $this->december));
        self::assertSame(180, $wide->overlapWith($twice, $this->december));
    }

    public function testSlotsAreComparedWhateverTheirOrder(): void
    {
        $late = $this->in('UTC', WeeklySlot::on(5, '18:00', '20:00'), WeeklySlot::on(2, '10:00', '11:00'));
        $early = $this->in('UTC', WeeklySlot::on(2, '10:30', '11:30'), WeeklySlot::on(5, '19:00', '21:00'));

        self::assertSame(90, $late->overlapWith($early, $this->december));
    }

    private function in(string $timeZone, WeeklySlot ...$slots): Availability
    {
        return Availability::in(new DateTimeZone($timeZone), array_values($slots));
    }
}
