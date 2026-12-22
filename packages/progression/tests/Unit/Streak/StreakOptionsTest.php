<?php

declare(strict_types=1);

namespace Tilttek\Progression\Tests\Unit\Streak;

use DateTimeImmutable;
use DateTimeZone;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Progression\Exception\InvalidProgression;
use Tilttek\Progression\Exception\StreakRefused;
use Tilttek\Progression\Streak\Excuse;
use Tilttek\Progression\Streak\Grace;
use Tilttek\Progression\Streak\Reminder;
use Tilttek\Progression\Streak\Schedule;
use Tilttek\Progression\Streak\SharedStreak;
use Tilttek\Progression\Streak\StreakCalculator;
use Tilttek\Progression\Streak\StreakRule;
use Tilttek\Progression\Streak\StreakRules;
use Tilttek\Progression\Streak\StreakStarted;
use Tilttek\Progression\Streak\StreakUnit;

#[CoversClass(Schedule::class)]
#[CoversClass(Excuse::class)]
#[CoversClass(SharedStreak::class)]
#[CoversClass(Reminder::class)]
#[CoversClass(StreakRule::class)]
#[CoversClass(StreakRules::class)]
#[CoversClass(StreakCalculator::class)]
#[CoversClass(StreakRefused::class)]
#[CoversClass(StreakStarted::class)]
final class StreakOptionsTest extends TestCase
{
    public function testAStartedStreakIsAFirstRunUnlessSaidToResume(): void
    {
        $member = ResourceReference::fromString('member:1');

        self::assertFalse(new StreakStarted('daily', $member, 20760, $this->at('2026-11-02 10:00'))->resumed);
        self::assertTrue(new StreakStarted('daily', $member, 20760, $this->at('2026-11-02 10:00'), true)->resumed);
    }

    public function testASchedule(): void
    {
        $schedule = Schedule::of(['fri', 'mon', 'wed', 'mon']);

        self::assertSame(['mon', 'wed', 'fri'], $schedule->days());
        // 2026-11-02 is day 20759, a Monday; day 0 was a Thursday, day -1 a Wednesday, day -4 a Sunday.
        self::assertSame([true, false, true, false, true, false, false], array_map($schedule->asks(...), range(20759, 20765)));
        self::assertSame([false, true, false, false], array_map($schedule->asks(...), [0, -1, -4, -7]));
        self::assertSame(['sun'], Schedule::of(['sun'])->days());
        self::assertTrue(Schedule::of(['sun'])->asks(-4));
    }

    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function wrongSchedules(): iterable
    {
        yield 'no day' => [[], 'A schedule asks for 1 to 6 days of the week; a streak of every day has none.'];
        yield 'every day' => [['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'], 'A schedule asks for 1 to 6 days of the week; a streak of every day has none.'];
        yield 'not a day' => [['mon', 'Monday'], '"Monday" is not a day of the week: mon, tue, wed, thu, fri, sat or sun.'];
    }

    /**
     * @param list<string> $days
     */
    #[DataProvider('wrongSchedules')]
    public function testAWrongSchedule(array $days, string $message): void
    {
        $this->expectExceptionObject(InvalidProgression::because($message));

        Schedule::of($days);
    }

    public function testAScheduleLeavesDaysOut(): void
    {
        $schedule = Schedule::of(['mon', 'wed', 'fri']);

        // Mon, Wed, Fri, Mon: the weekend and the days between are neither asked for nor counted, Tuesday's gesture included.
        $status = StreakCalculator::status('club', [20759, 20760, 20761, 20763, 20766], [], null, 20767, $schedule);
        self::assertSame([4, 4, 20759, 20766, 0], [$status->current, $status->best, $status->start, $status->lastActive, $status->graceLeft]);

        // Wednesday missed: the run breaks on it.
        $status = StreakCalculator::status('club', [20759, 20763], [], null, 20764, $schedule);
        self::assertSame([1, 1, 20763], [$status->current, $status->best, $status->start]);

        self::assertSame(0, StreakCalculator::status('club', [20760], [], null, 20760, $schedule)->current);
        self::assertSame(2, StreakCalculator::status('club', [20759, 20761], [], null, 20762, $schedule)->best);
        self::assertSame(1, StreakCalculator::status('club', [20759, 20761], [], null, 20762)->best);
    }

    public function testAnExcuse(): void
    {
        $excuse = new Excuse(str_repeat('k', 255), $this->at('2026-12-12 22:00'), $this->at('2026-12-14 00:00'), ['daily', 'weekly']);
        $utc = new DateTimeZone('UTC');

        self::assertTrue($excuse->excuses('daily'));
        self::assertFalse($excuse->excuses('other'));
        self::assertTrue(new Excuse('k', $this->at('2026-12-12 22:00'), $this->at('2026-12-13 00:00'))->excuses('other'));
        // Until midnight, excluded: the 14th is not touched.
        self::assertSame([20799, 20800], $excuse->units(StreakUnit::Day, $utc, 0));
        self::assertSame([20800, 20801], $excuse->units(StreakUnit::Day, new DateTimeZone('Asia/Tokyo'), 0));
        self::assertSame([20798, 20799, 20800], $excuse->units(StreakUnit::Day, $utc, 23 * 60));
        self::assertSame([2971], $excuse->units(StreakUnit::Week, $utc, 0));
        self::assertSame([20799], new Excuse('k', $this->at('2026-12-12 22:00'), $this->at('2026-12-12 22:00:01'))->units(StreakUnit::Day, $utc, 0));
        self::assertCount(366, new Excuse('k', $this->at('2026-01-01 00:00'), $this->at('2027-01-02 00:00'))->units(StreakUnit::Day, $utc, 0));
    }

    public function testAnExcuseOfSomeMembers(): void
    {
        [$one, $two, $three] = [$this->ref('member:1'), $this->ref('member:2'), $this->ref('member:3')];
        $everyone = new Excuse('k', $this->at('2026-12-12 22:00'), $this->at('2026-12-13 00:00'));
        $pair = new Excuse('k', $this->at('2026-12-12 22:00'), $this->at('2026-12-13 00:00'), ['daily'], [$one, $two, $this->ref('member:1')]);

        self::assertSame([], $everyone->members);
        self::assertTrue($everyone->covers($three));
        self::assertFalse($everyone->names($three));
        self::assertEquals([$one, $two], $pair->members);
        self::assertTrue($pair->covers($two));
        self::assertTrue($pair->names($two));
        self::assertFalse($pair->covers($three));
        self::assertFalse($pair->names($three));

        // Taken out, a member leaves the others named; the last one takes the excuse with them, which would otherwise
        // be every member's.
        self::assertEquals(new Excuse('k', $pair->from, $pair->until, ['daily'], [$two]), $pair->without($one));
        self::assertNull(new Excuse('k', $pair->from, $pair->until, [], [$two])->without($two));
        self::assertSame($pair, $pair->without($three));
        self::assertSame($everyone, $everyone->without($three));
        self::assertCount(Excuse::MAX_MEMBERS, new Excuse('k', $pair->from, $pair->until, [], $this->members(Excuse::MAX_MEMBERS))->members);
    }

    public function testAnExcuseOfTooManyMembers(): void
    {
        $this->expectExceptionObject(InvalidProgression::because('An excuse names at most 1000 members.'));

        new Excuse('k', $this->at('2026-12-12 22:00'), $this->at('2026-12-13 00:00'), [], $this->members(Excuse::MAX_MEMBERS + 1));
    }

    /**
     * @return iterable<string, array{string, string, string, list<string>, string}>
     */
    public static function wrongExcuses(): iterable
    {
        yield 'no key' => ['', '2026-12-12 22:00', '2026-12-13 00:00', [], 'An excuse key is 1 to 255 bytes.'];
        yield 'a key too long' => [str_repeat('k', 256), '2026-12-12 22:00', '2026-12-13 00:00', [], 'An excuse key is 1 to 255 bytes.'];
        yield 'an end at its start' => ['k', '2026-12-12 22:00', '2026-12-12 22:00', [], 'An excuse ends after it starts, at most 366 days later.'];
        yield 'an end before its start' => ['k', '2026-12-12 22:00', '2026-12-11 22:00', [], 'An excuse ends after it starts, at most 366 days later.'];
        yield 'more than a year' => ['k', '2026-01-01 00:00', '2027-01-02 00:00:01', [], 'An excuse ends after it starts, at most 366 days later.'];
        yield 'a wrong streak' => ['k', '2026-12-12 22:00', '2026-12-13 00:00', ['Daily'], '"Daily" is not a streak name: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.'];
    }

    /**
     * @param list<string> $streaks
     */
    #[DataProvider('wrongExcuses')]
    public function testAWrongExcuse(string $key, string $from, string $until, array $streaks, string $message): void
    {
        $this->expectExceptionObject(InvalidProgression::because($message));

        new Excuse($key, $this->at($from), $this->at($until), $streaks);
    }

    public function testASharedStreak(): void
    {
        $shared = new SharedStreak(str_repeat('s', 255), 'daily', $this->ref('member:1'), $this->ref('member:2'), $this->at('2026-11-02 10:00'));

        self::assertFalse($shared->isAccepted());
        self::assertTrue($shared->involves($this->ref('member:1')));
        self::assertTrue($shared->involves($this->ref('member:2')));
        self::assertFalse($shared->involves($this->ref('member:3')));

        $accepted = $shared->accepted($this->at('2026-11-03 10:00'));
        self::assertTrue($accepted->isAccepted());
        self::assertEquals(new SharedStreak($shared->key, 'daily', $this->ref('member:1'), $this->ref('member:2'), $this->at('2026-11-02 10:00'), $this->at('2026-11-03 10:00')), $accepted);

        // The run seen goes along with the acceptance, and the acceptance with the run seen.
        self::assertFalse($shared->isAlive());
        $seen = $accepted->seenAt(3, 20762);
        self::assertTrue($seen->isAlive());
        self::assertEquals(new SharedStreak($shared->key, 'daily', $this->ref('member:1'), $this->ref('member:2'), $this->at('2026-11-02 10:00'), $this->at('2026-11-03 10:00'), 3, 20762), $seen);
        self::assertEquals($seen, $shared->seenAt(3, 20762)->accepted($this->at('2026-11-03 10:00')));
        self::assertFalse($seen->seenAt(0, 20762)->isAlive());
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function wrongSharedStreaks(): iterable
    {
        yield 'no key' => ['', 'daily', 'member:2', 'A shared streak key is 1 to 255 bytes.'];
        yield 'a key too long' => [str_repeat('s', 256), 'daily', 'member:2', 'A shared streak key is 1 to 255 bytes.'];
        yield 'a wrong streak' => ['s', 'Daily', 'member:2', '"Daily" is not a streak name: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.'];
        yield 'with oneself' => ['s', 'daily', 'member:1', 'A member shares a streak with another member, not with themselves.'];
    }

    #[DataProvider('wrongSharedStreaks')]
    public function testAWrongSharedStreak(string $key, string $streak, string $invitee, string $message): void
    {
        $this->expectExceptionObject(InvalidProgression::because($message));

        new SharedStreak($key, $streak, $this->ref('member:1'), $this->ref($invitee), $this->at('2026-11-02 10:00'));
    }

    public function testAReminder(): void
    {
        $reminder = new Reminder('daily', $this->ref('member:1'), 1439);

        self::assertNull($reminder->lastUnit);
        self::assertEquals(new Reminder('daily', $this->ref('member:1'), 1439, 20759), $reminder->toldFor(20759));
        self::assertSame(0, new Reminder('daily', $this->ref('member:1'), 0)->minutes);

        $this->expectExceptionObject(InvalidProgression::because('A day starts 0 to 1439 minutes after midnight; 1440 is not.'));

        new Reminder('daily', $this->ref('member:1'), 1440);
    }

    public function testARuleWithItsOptions(): void
    {
        $rules = StreakRules::fromArray([
            'club' => ['verbs' => ['session.played'], 'schedule' => ['mon', 'wed'], 'catch_up' => '12:00', 'pause_per_year' => 14],
            'plain' => ['verbs' => ['game.played'], 'schedule' => null, 'catch_up' => null],
        ]);
        $club = $rules->get('club');
        $plain = $rules->get('plain');

        self::assertSame(['mon', 'wed'], $club->schedule?->days());
        self::assertSame(720, $club->catchUp);
        self::assertSame(14, $club->pausePerYear);
        self::assertTrue($club->asks(20759));
        self::assertFalse($club->asks(20760));
        self::assertNull($plain->schedule);
        self::assertNull($plain->catchUp);
        self::assertSame(0, $plain->pausePerYear);
        self::assertTrue($plain->asks(20760));
        self::assertSame(1439, new StreakRule('a', ['v'], catchUp: 1439)->catchUp);
        self::assertSame(1, new StreakRule('a', ['v'], catchUp: 1)->catchUp);
        self::assertSame(366, new StreakRule('a', ['v'], pausePerYear: 366)->pausePerYear);
        self::assertSame(0, new StreakRule('a', ['v'])->pausePerYear);
    }

    /**
     * @return iterable<string, array{array{verbs: list<string>, unit?: string, schedule?: list<string>, catch_up?: string, pause_per_year?: int}, string}>
     */
    public static function wrongRules(): iterable
    {
        yield 'a weekly schedule' => [['verbs' => ['v'], 'unit' => 'week', 'schedule' => ['mon']], 'The streak "s" counts weeks: only a daily streak has a schedule.'];
        yield 'a catch-up of nothing' => [['verbs' => ['v'], 'catch_up' => '00:00'], 'The streak "s" catches up 1 to 1439 minutes after a unit ends; 0 is not.'];
        yield 'a catch-up not written HH:MM' => [['verbs' => ['v'], 'catch_up' => '12h'], 'A catch-up is written HH:MM; "12h" is not.'];
        yield 'a negative pause' => [['verbs' => ['v'], 'pause_per_year' => -1], 'The streak "s" is paused 0 to 366 units a year; -1 is not.'];
        yield 'a pause too long' => [['verbs' => ['v'], 'pause_per_year' => 367], 'The streak "s" is paused 0 to 366 units a year; 367 is not.'];
    }

    /**
     * @param array{verbs: list<string>, unit?: string, schedule?: list<string>, catch_up?: string, pause_per_year?: int} $rule
     */
    #[DataProvider('wrongRules')]
    public function testAWrongRule(array $rule, string $message): void
    {
        $this->expectExceptionObject(InvalidProgression::because($message));

        StreakRules::fromArray(['s' => $rule]);
    }

    public function testACatchUpLongerThanADay(): void
    {
        $this->expectExceptionObject(InvalidProgression::because('The streak "s" catches up 1 to 1439 minutes after a unit ends; 1440 is not.'));

        new StreakRule('s', ['v'], catchUp: 1440);
    }

    public function testTheUnitAGestureCountsFor(): void
    {
        $utc = new DateTimeZone('UTC');
        $plain = new StreakRule('s', ['v']);
        $daily = new StreakRule('s', ['v'], catchUp: 600);
        $weekly = new StreakRule('s', ['v'], StreakUnit::Week, new Grace(1, 4), catchUp: 600);

        // Without a catch-up, a gesture counts for its own day, however late it is recorded.
        self::assertSame(20759, $plain->unitOf($this->at('2026-11-02 22:00'), $this->at('2026-11-09 12:00'), $utc, 0));
        // Within ten hours after the day ends, yesterday's gesture still counts for yesterday; from then on, for today.
        self::assertSame(20759, $daily->unitOf($this->at('2026-11-02 22:00'), $this->at('2026-11-03 09:59:59'), $utc, 0));
        self::assertSame(20760, $daily->unitOf($this->at('2026-11-02 22:00'), $this->at('2026-11-03 10:00'), $utc, 0));
        self::assertSame(20761, $daily->unitOf($this->at('2026-11-02 22:00'), $this->at('2026-11-04 01:00'), $utc, 0));
        // Recorded the same day, or ahead of when it occurred, it counts for its day.
        self::assertSame(20759, $daily->unitOf($this->at('2026-11-02 22:00'), $this->at('2026-11-02 23:00'), $utc, 0));
        self::assertSame(20760, $daily->unitOf($this->at('2026-11-03 09:00'), $this->at('2026-11-02 23:00'), $utc, 0));
        // The day ends at 04:00: the catch-up runs until 14:00.
        self::assertSame(20759, $daily->unitOf($this->at('2026-11-03 02:00'), $this->at('2026-11-03 13:59:59'), $utc, 240));
        self::assertSame(20760, $daily->unitOf($this->at('2026-11-03 02:00'), $this->at('2026-11-03 14:00'), $utc, 240));
        // A week catches up on the Monday after it.
        self::assertSame(2966, $weekly->unitOf($this->at('2026-11-08 22:00'), $this->at('2026-11-09 09:59:59'), $utc, 0));
        self::assertSame(2967, $weekly->unitOf($this->at('2026-11-08 22:00'), $this->at('2026-11-09 10:00'), $utc, 0));
    }

    private function ref(string $reference): ResourceReference
    {
        return ResourceReference::fromString($reference);
    }

    /**
     * @return list<ResourceReference>
     */
    private function members(int $count): array
    {
        return array_map(static fn (int $id): ResourceReference => ResourceReference::of('member', (string) $id), range(1, $count));
    }

    private function at(string $moment): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }

    public function testTheDaysOfAnExcuseAreRightWhereTheClocksChangeAtMidnight(): void
    {
        $zone = new DateTimeZone('America/Havana');

        self::assertCount(1, new Excuse('k', new DateTimeImmutable('2026-03-07', $zone), new DateTimeImmutable('2026-03-08', $zone))->units(StreakUnit::Day, $zone, 0));
    }

    public function testTheTimeToCatchUpLastsItsMinutesWhenTheClocksGoBack(): void
    {
        $zone = new DateTimeZone('America/Toronto');
        $recordedAt = new DateTimeImmutable('2026-11-01T01:30:00-05:00')->setTimezone($zone);
        $rule = new StreakRule('daily', ['game.played'], catchUp: 120);

        self::assertSame(StreakUnit::Day->index($recordedAt, $zone), $rule->unitOf(new DateTimeImmutable('2026-10-31 23:45', $zone), $recordedAt, $zone, 0));
    }
}
