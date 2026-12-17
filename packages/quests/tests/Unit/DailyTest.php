<?php

declare(strict_types=1);

namespace Tilttek\Quests\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Quests\Chains;
use Tilttek\Quests\Completion;
use Tilttek\Quests\Contribution;
use Tilttek\Quests\Draw\DailyDraw;
use Tilttek\Quests\Draw\DrawnQuests;
use Tilttek\Quests\Enrolment;
use Tilttek\Quests\Evaluator;
use Tilttek\Quests\Exception\InvalidQuest;
use Tilttek\Quests\Exception\QuestRefused;
use Tilttek\Quests\InMemoryCatalog;
use Tilttek\Quests\Names;
use Tilttek\Quests\Progress\Finish;
use Tilttek\Quests\Progress\ProgressCalculator;
use Tilttek\Quests\Progress\QuestProgress;
use Tilttek\Quests\Progress\StepProgress;
use Tilttek\Quests\Quest;
use Tilttek\Quests\QuestCompleted;
use Tilttek\Quests\QuestKind;
use Tilttek\Quests\QuestProjection;
use Tilttek\Quests\QuestReader;
use Tilttek\Quests\Quests;
use Tilttek\Quests\QuestState;
use Tilttek\Quests\QuestStatus;
use Tilttek\Quests\Schedule\Daily;
use Tilttek\Quests\Schedule\Dated;
use Tilttek\Quests\Schedule\Occurrence;
use Tilttek\Quests\Schedule\Permanent;
use Tilttek\Quests\Schedule\Rollover;
use Tilttek\Quests\Scope;
use Tilttek\Quests\Step;
use Tilttek\Quests\StepMeasure;
use Tilttek\Quests\Store\InMemoryCompletionStore;
use Tilttek\Quests\Store\InMemoryContributionStore;
use Tilttek\Quests\Store\InMemoryDuelStore;
use Tilttek\Quests\Store\InMemoryEnrolmentStore;
use Tilttek\Quests\Tests\Unit\Fixture\Kit;
use Tilttek\Quests\Window;

#[CoversClass(Rollover::class)]
#[CoversClass(Daily::class)]
#[CoversClass(DailyDraw::class)]
#[CoversClass(DrawnQuests::class)]
#[CoversClass(QuestReader::class)]
#[CoversClass(Quest::class)]
#[CoversClass(Evaluator::class)]
#[CoversClass(Quests::class)]
#[CoversClass(QuestProjection::class)]
#[CoversClass(Step::class)]
#[CoversClass(Scope::class)]
#[CoversClass(StepMeasure::class)]
#[CoversClass(Window::class)]
#[CoversClass(Occurrence::class)]
#[CoversClass(Dated::class)]
#[CoversClass(Permanent::class)]
#[CoversClass(Enrolment::class)]
#[CoversClass(Completion::class)]
#[CoversClass(Contribution::class)]
#[CoversClass(ProgressCalculator::class)]
#[CoversClass(QuestProgress::class)]
#[CoversClass(StepProgress::class)]
#[CoversClass(Finish::class)]
#[CoversClass(InMemoryContributionStore::class)]
#[CoversClass(InMemoryEnrolmentStore::class)]
#[CoversClass(InMemoryCompletionStore::class)]
#[CoversClass(InMemoryDuelStore::class)]
#[CoversClass(InMemoryCatalog::class)]
#[CoversClass(Chains::class)]
#[CoversClass(Names::class)]
#[CoversClass(QuestCompleted::class)]
#[CoversClass(QuestStatus::class)]
final class DailyTest extends TestCase
{
    private const string CLUB = 'America/Toronto';

    private const array PLAY = [['verbs' => ['game.played'], 'count' => 3]];

    public function testTheDayOfAClubTurnsOverAtItsRollover(): void
    {
        $rollover = new Rollover(new DateTimeZone(self::CLUB), 4);

        // 23:50 and 00:10 in Toronto are one evening; 04:00 starts the next day.
        self::assertSame('2026-12-10', $rollover->dayOf(new DateTimeImmutable('2026-12-11 04:50 UTC')));
        self::assertSame('2026-12-10', $rollover->dayOf(new DateTimeImmutable('2026-12-11 05:10 UTC')));
        self::assertSame('2026-12-10', $rollover->dayOf(new DateTimeImmutable('2026-12-11 08:59:59 UTC')));
        self::assertSame('2026-12-11', $rollover->dayOf(new DateTimeImmutable('2026-12-11 09:00 UTC')));
        self::assertEquals(new DateTimeImmutable('2026-12-10 04:00', new DateTimeZone(self::CLUB)), $rollover->startOf('2026-12-10'));
        self::assertSame('2026-12-11T04:00:00-05:00', $rollover->endOf('2026-12-10')->format(\DATE_ATOM));
        self::assertSame(self::CLUB, $rollover->endOf('2026-12-10')->getTimezone()->getName());
    }

    public function testAMidnightRolloverIsTheCalendarDayOfTheClub(): void
    {
        $rollover = new Rollover(new DateTimeZone(self::CLUB));

        self::assertSame('2026-12-10', $rollover->dayOf(new DateTimeImmutable('2026-12-11 04:59:59 UTC')));
        self::assertSame('2026-12-11', $rollover->dayOf(new DateTimeImmutable('2026-12-11 05:00 UTC')));
        self::assertSame('2026-12-31', $rollover->dayOf(new DateTimeImmutable('2027-01-01 04:00 UTC')));
        self::assertSame('2027-01-01T00:00:00-05:00', $rollover->endOf('2026-12-31')->format(\DATE_ATOM));
    }

    public function testADayLastsFromOneRolloverToTheNextWhenTheClocksChange(): void
    {
        $rollover = Rollover::at('02:30', new DateTimeZone(self::CLUB));

        // 2027-03-14 02:30 does not exist in Toronto: the day starts at 03:30, after the gap.
        self::assertSame('2027-03-14T03:30:00-04:00', $rollover->startOf('2027-03-14')->format(\DATE_ATOM));
        self::assertSame('2027-03-13', $rollover->dayOf(new DateTimeImmutable('2027-03-14 07:29:59 UTC')));
        self::assertSame('2027-03-14', $rollover->dayOf(new DateTimeImmutable('2027-03-14 07:30 UTC')));

        $four = new Rollover(new DateTimeZone(self::CLUB), 4);
        self::assertSame(23 * 3600, $four->endOf('2027-03-13')->getTimestamp() - $four->startOf('2027-03-13')->getTimestamp());
        self::assertSame(25 * 3600, $four->endOf('2026-10-31')->getTimestamp() - $four->startOf('2026-10-31')->getTimestamp());
    }

    public function testTheRolloverAtTheLastMinuteOfTheDay(): void
    {
        $rollover = Rollover::at('23:59', new DateTimeZone('UTC'));

        self::assertSame(23, $rollover->hour);
        self::assertSame(59, $rollover->minute);
        self::assertSame('2026-12-09', $rollover->dayOf(new DateTimeImmutable('2026-12-10 23:58:59 UTC')));
        self::assertSame('2026-12-10', $rollover->dayOf(new DateTimeImmutable('2026-12-10 23:59 UTC')));
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function wrongTimes(): iterable
    {
        yield 'hour before midnight' => [-1, 0];
        yield 'hour 24' => [24, 0];
        yield 'minute before the hour' => [4, -1];
        yield 'minute 60' => [4, 60];
    }

    #[DataProvider('wrongTimes')]
    public function testARolloverOutsideTheDayIsRefused(int $hour, int $minute): void
    {
        $this->expectException(InvalidQuest::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('A day turns over at a time from 00:00 to 23:59; %02d:%02d is not one.', $hour, $minute));

        new Rollover(new DateTimeZone('UTC'), $hour, $minute);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function wrongWrittenTimes(): iterable
    {
        yield 'hour alone' => ['4'];
        yield 'one digit' => ['4:00'];
        yield 'seconds' => ['04:00:00'];
        yield 'text before' => ['at 04:00'];
        yield 'line after' => ["04:00\n"];
    }

    #[DataProvider('wrongWrittenTimes')]
    public function testARolloverIsWrittenHoursAndMinutes(string $time): void
    {
        $this->expectException(InvalidQuest::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('A day turns over at a time written HH:MM; "%s" is not one.', $time));

        Rollover::at($time, new DateTimeZone('UTC'));
    }

    public function testARolloverWrittenOutOfTheDayIsRefused(): void
    {
        $this->expectException(InvalidQuest::class);
        $this->expectExceptionMessageIsOrContains('24:00 is not one.');

        Rollover::at('24:00', new DateTimeZone('UTC'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function wrongDays(): iterable
    {
        yield 'no day' => [''];
        yield 'day out of the month' => ['2026-02-30'];
        yield 'with a time' => ['2026-12-10 04:00'];
    }

    #[DataProvider('wrongDays')]
    public function testADayIsWrittenAsADate(string $day): void
    {
        $this->expectException(InvalidQuest::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('"%s" is not a day written Y-m-d.', $day));

        new Rollover(new DateTimeZone('UTC'))->startOf($day);
    }

    public function testADailyQuestComesBackEachDayBetweenItsBounds(): void
    {
        $utc = new DateTimeZone('UTC');
        $daily = new Daily(new Rollover($utc, 4), new DateTimeImmutable('2026-12-01 10:00 UTC'), new DateTimeImmutable('2026-12-03 12:00 UTC'));

        self::assertNotInstanceOf(Occurrence::class, $daily->occurrenceAt(new DateTimeImmutable('2026-12-01 09:59:59 UTC')));
        self::assertNotInstanceOf(Occurrence::class, $daily->occurrenceAt(new DateTimeImmutable('2026-12-03 12:00 UTC')));

        $first = $daily->occurrenceAt(new DateTimeImmutable('2026-12-01 10:00 UTC'));
        self::assertInstanceOf(Occurrence::class, $first);
        self::assertSame('2026-12-01', $first->code);
        self::assertEquals(new DateTimeImmutable('2026-12-01 10:00 UTC'), $first->opensAt);
        self::assertEquals(new DateTimeImmutable('2026-12-02 04:00 UTC'), $first->closesAt);

        $middle = $daily->occurrenceAt(new DateTimeImmutable('2026-12-03 03:00 UTC'));
        self::assertInstanceOf(Occurrence::class, $middle);
        self::assertSame('2026-12-02', $middle->code);
        self::assertEquals(new DateTimeImmutable('2026-12-02 04:00 UTC'), $middle->opensAt);
        self::assertEquals(new DateTimeImmutable('2026-12-03 04:00 UTC'), $middle->closesAt);

        $last = $daily->occurrenceAt(new DateTimeImmutable('2026-12-03 11:59:59 UTC'));
        self::assertInstanceOf(Occurrence::class, $last);
        self::assertSame('2026-12-03', $last->code);
        self::assertEquals(new DateTimeImmutable('2026-12-03 04:00 UTC'), $last->opensAt);
        self::assertEquals(new DateTimeImmutable('2026-12-03 12:00 UTC'), $last->closesAt);
    }

    public function testADailyQuestWithoutBoundsAlwaysComesBack(): void
    {
        $occurrence = new Daily(new Rollover(new DateTimeZone('UTC')))->occurrenceAt(new DateTimeImmutable('1990-05-01 00:00 UTC'));

        self::assertInstanceOf(Occurrence::class, $occurrence);
        self::assertSame('1990-05-01', $occurrence->code);
        self::assertEquals(new DateTimeImmutable('1990-05-02 00:00 UTC'), $occurrence->closesAt);
    }

    public function testADailyQuestStopsAfterItStarts(): void
    {
        $this->expectException(InvalidQuest::class);
        $this->expectExceptionMessageIsOrContains('A daily quest stops coming back after it starts.');

        new Daily(new Rollover(new DateTimeZone('UTC')), new DateTimeImmutable('2026-12-01 UTC'), new DateTimeImmutable('2026-12-01 UTC'));
    }

    public function testTheReaderReadsADailyQuestInTheClubsTimezone(): void
    {
        $reader = new QuestReader('Europe/Paris');
        $quest = $reader->read('evening', ['daily' => ['at' => '04:00', 'timezone' => self::CLUB], 'opens' => '2026-12-01', 'steps' => self::PLAY, 'pool' => 'tonight']);

        self::assertInstanceOf(Daily::class, $quest->schedule);
        self::assertSame(self::CLUB, $quest->schedule->rollover->timezone->getName());
        self::assertSame(4, $quest->schedule->rollover->hour);
        self::assertEquals(new DateTimeImmutable('2026-12-01', new DateTimeZone('Europe/Paris')), $quest->schedule->opensAt);
        self::assertNull($quest->schedule->closesAt);
        self::assertSame('tonight', $quest->pool);

        $midnight = $reader->read('morning', ['daily' => true, 'closes' => '2027-01-01', 'steps' => self::PLAY]);
        self::assertInstanceOf(Daily::class, $midnight->schedule);
        self::assertSame('Europe/Paris', $midnight->schedule->rollover->timezone->getName());
        self::assertSame(0, $midnight->schedule->rollover->hour);
        self::assertSame(0, $midnight->schedule->rollover->minute);
        self::assertNull($midnight->pool);

        $readerZone = $reader->read('noon', ['daily' => ['at' => '12:30'], 'steps' => self::PLAY]);
        self::assertInstanceOf(Daily::class, $readerZone->schedule);
        self::assertSame('Europe/Paris', $readerZone->schedule->rollover->timezone->getName());
        self::assertSame(30, $readerZone->schedule->rollover->minute);

        self::assertInstanceOf(Permanent::class, $reader->read('always', ['daily' => false, 'steps' => self::PLAY])->schedule);
        self::assertInstanceOf(Dated::class, $reader->read('dated', ['daily' => false, 'opens' => '2026-12-01', 'steps' => self::PLAY])->schedule);
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, string}>
     */
    public static function wrongDailies(): iterable
    {
        yield 'daily as text' => [['daily' => 'yes', 'steps' => self::PLAY], 'The "daily" of "q" is true or false, or holds the time its day turns over at and its timezone.'];
        yield 'daily with an unknown key' => [['daily' => ['at' => '04:00', 'every' => 2], 'steps' => self::PLAY], 'The "daily" of "q" is true or false, or holds the time its day turns over at and its timezone.'];
        yield 'unknown timezone' => [['daily' => ['timezone' => 'Mars/Olympus'], 'steps' => self::PLAY], 'The day of "q" turns over in a timezone; "Mars/Olympus" is not one.'];
        yield 'time as a number' => [['daily' => ['at' => 4], 'steps' => self::PLAY], 'The "at" of "q" is a string.'];
        yield 'wrong time' => [['daily' => ['at' => '4h'], 'steps' => self::PLAY], 'A day turns over at a time written HH:MM; "4h" is not one.'];
        yield 'bounds the wrong way' => [['daily' => true, 'opens' => '2026-12-02', 'closes' => '2026-12-01', 'steps' => self::PLAY], 'A daily quest stops coming back after it starts.'];
        yield 'pool as a list' => [['pool' => ['a'], 'steps' => self::PLAY], 'The "pool" of "q" is a string.'];
        yield 'pool wrongly named' => [['pool' => 'Tonight', 'steps' => self::PLAY], '"Tonight" is not a pool code'];
        yield 'pool of a team quest' => [['kind' => 'team', 'pool' => 'tonight', 'steps' => self::PLAY], 'Only a personal quest is drawn for a member; "q" is a team quest.'];
    }

    /**
     * @param array<array-key, mixed> $definition
     */
    #[DataProvider('wrongDailies')]
    public function testAWrongDailyQuestIsRefused(array $definition, string $message): void
    {
        $this->expectException(InvalidQuest::class);
        $this->expectExceptionMessageIsOrContains($message);

        new QuestReader()->read('q', $definition);
    }

    public function testAnEveningPastMidnightCountsForTheSameDayUntilTheRollover(): void
    {
        $kit = Kit::of(['evening' => ['daily' => ['at' => '04:00', 'timezone' => self::CLUB], 'steps' => self::PLAY]]);
        $member = Kit::ref('member:ada');

        // 23:40 and 23:50 on 10 December, then 00:10 on the 11th, in Toronto.
        $kit->record('a1', 'member:ada', 'game.played', '2026-12-11 04:40');
        $kit->record('a2', 'member:ada', 'game.played', '2026-12-11 04:50');
        $kit->record('a3', 'member:ada', 'game.played', '2026-12-11 05:10');

        self::assertCount(1, $kit->recorder->completed);
        self::assertSame('2026-12-10', $kit->recorder->completed[0]->completion->occurrence);

        // At 03:59 the member sees the three games and when the quest comes back, in the club's timezone.
        $kit->at('2026-12-11 08:59');
        $status = $kit->quests->status($member, 'evening');
        self::assertSame(QuestState::Completed, $status->state);
        self::assertSame(3, $status->progress->steps[0]->current());
        self::assertSame('2026-12-11T04:00:00-05:00', $status->occurrence?->closesAt?->format(\DATE_ATOM));

        // At 04:00 the quest is back, its progress starting over; reading it gave no reward.
        $kit->at('2026-12-11 09:00');
        $status = $kit->quests->status($member, 'evening');
        self::assertSame(QuestState::UnderWay, $status->state);
        self::assertSame('2026-12-11', $status->occurrence?->code);
        self::assertSame(0, $status->progress->steps[0]->current());
        self::assertCount(1, $kit->recorder->completed);

        $kit->record('b1', 'member:ada', 'game.played', '2026-12-11 23:00');
        $kit->record('b2', 'member:ada', 'game.played', '2026-12-11 23:10');
        $kit->record('b3', 'member:ada', 'game.played', '2026-12-12 08:00');
        self::assertCount(2, $kit->recorder->completed);
        self::assertSame('2026-12-11', $kit->recorder->completed[1]->completion->occurrence);
    }

    public function testAGameAfterTheRolloverStartsTheNextDay(): void
    {
        $kit = Kit::of(['evening' => ['daily' => ['at' => '04:00', 'timezone' => self::CLUB], 'steps' => self::PLAY]]);

        $kit->record('a1', 'member:ada', 'game.played', '2026-12-11 07:00');
        $kit->record('a2', 'member:ada', 'game.played', '2026-12-11 08:59');
        $kit->record('a3', 'member:ada', 'game.played', '2026-12-11 09:00');

        self::assertSame([], $kit->recorder->completed);
        self::assertSame(1, $kit->quests->status(Kit::ref('member:ada'), 'evening')->progress->steps[0]->current());
    }

    public function testEachMemberDrawsTheSameQuestsAllDayLong(): void
    {
        $kit = $this->drawing(2);
        $ada = Kit::ref('member:ada');

        $kit->at('2026-12-10 09:00');
        $morning = $kit->quests->drawnToday($ada, 'tonight');
        self::assertInstanceOf(DrawnQuests::class, $morning);
        self::assertSame('tonight', $morning->pool);
        self::assertSame('2026-12-10', $morning->day);
        self::assertSame('2026-12-11T04:00:00-05:00', $morning->until->format(\DATE_ATOM));
        self::assertCount(2, $morning->quests);
        self::assertSame(5, $morning->pooled);
        self::assertSame(5, $morning->open);
        self::assertFalse($morning->isEmptyPool());
        self::assertSame(array_unique($morning->quests), $morning->quests);

        $kit->at('2026-12-11 08:59');
        self::assertSame($morning->quests, $kit->quests->drawnToday($ada, 'tonight')?->quests);

        $days = [];
        $members = [];

        foreach (range(1, 20) as $day) {
            $kit->at(\sprintf('2026-12-%02d 12:00', $day));
            $days[implode(',', $kit->quests->drawnToday($ada, 'tonight')->quests ?? [])] = true;
            $members[implode(',', $kit->quests->drawnToday(Kit::ref('member:m'.$day), 'tonight')->quests ?? [])] = true;
        }

        self::assertGreaterThan(3, \count($days));
        self::assertGreaterThan(3, \count($members));
    }

    public function testTheDrawDependsOnTheSalt(): void
    {
        $draws = [];

        foreach (range(1, 10) as $salt) {
            $kit = $this->drawing(2, 'salt-'.$salt);
            $kit->at('2026-12-10 12:00');
            $draws[implode(',', $kit->quests->drawnToday(Kit::ref('member:ada'), 'tonight')->quests ?? [])] = true;
        }

        self::assertGreaterThan(3, \count($draws));
    }

    public function testADrawIsTheOrderOfTheQuestsKeyedOnThePoolTheDayAndTheMember(): void
    {
        $kit = $this->drawing(5);
        $kit->at('2026-12-10 12:00');

        self::assertSame('tilttek_quests.daily_draw', DailyDraw::KEY_USAGE);
        self::assertSame(
            $this->order(hash_hkdf('sha256', 'salt', 32, DailyDraw::KEY_USAGE)),
            $kit->quests->drawnToday(Kit::ref('member:ada'), 'tonight')?->quests,
        );
    }

    public function testTheDrawIsNotKeyedOnTheSaltItself(): void
    {
        $kit = $this->drawing(5);
        $kit->at('2026-12-10 12:00');

        self::assertNotSame($this->order('salt'), $kit->quests->drawnToday(Kit::ref('member:ada'), 'tonight')?->quests);
    }

    public function testOnlyTheQuestsDrawnCountForTheMember(): void
    {
        $kit = $this->drawing(2);
        $ada = Kit::ref('member:ada');
        $kit->at('2026-12-10 12:00');
        $drawn = $kit->quests->drawnToday($ada, 'tonight')->quests ?? [];

        foreach (range(1, 3) as $game) {
            $kit->record('g'.$game, 'member:ada', 'game.played', '2026-12-10 2'.$game.':00');
        }

        $completed = array_map(static fn (QuestCompleted $completed): string => $completed->quest->code, $kit->recorder->completed);
        sort($completed);
        $sorted = $drawn;
        sort($sorted);
        self::assertSame($sorted, $completed);
        self::assertSame('member:ada', $kit->recorder->completed[0]->completion->subject->toString());

        $board = array_map(static fn (QuestStatus $status): string => $status->quest->code, $kit->quests->board($ada));
        self::assertSame(['always', ...$sorted], $board);

        $undrawn = array_first(array_diff(['q1', 'q2', 'q3', 'q4', 'q5'], $drawn)) ?? self::fail('Three quests of the pool are not drawn.');
        $status = $kit->quests->status($ada, $undrawn);
        self::assertSame(QuestState::Closed, $status->state);
        self::assertNull($status->occurrence);
        self::assertSame(0, $status->progress->done());
        self::assertSame(QuestState::Completed, $kit->quests->status($ada, $drawn[0])->state);
        self::assertSame([], $kit->contributions->of($undrawn, [$ada]));
    }

    public function testAQuestNotDrawnTodayIsNeitherAcceptedNorAbandoned(): void
    {
        $kit = $this->drawing(1, admission: 'accept');
        $ada = Kit::ref('member:ada');
        $kit->at('2026-12-10 12:00');
        $drawn = $kit->quests->drawnToday($ada, 'tonight')->quests[0] ?? '';
        $undrawn = array_first(array_diff(['q1', 'q2', 'q3', 'q4', 'q5'], [$drawn])) ?? self::fail('Four quests of the pool are not drawn.');

        self::assertSame(QuestState::Available, $kit->quests->status($ada, $drawn)->state);
        $kit->quests->accept($ada, $drawn);
        self::assertSame(QuestState::Abandoned, $kit->quests->status($ada, $kit->quests->abandon($ada, $drawn)->quest)->state);

        $decisions = [
            'accept' => static fn (): Enrolment => $kit->quests->accept($ada, $undrawn),
            'abandon' => static fn (): Enrolment => $kit->quests->abandon($ada, $undrawn),
        ];

        foreach ($decisions as $decision) {
            try {
                $decision();
                self::fail('A quest not drawn today is refused.');
            } catch (QuestRefused $refused) {
                self::assertSame(\sprintf('"%s" is not among the member\'s quests of the day.', $undrawn), $refused->getMessage());
            }
        }

        self::assertNull($kit->enrolments->find($undrawn, $ada));
    }

    public function testAPoolWithoutQuestsIsToldFromADayWithoutOpenQuests(): void
    {
        $kit = $this->drawing(2);
        $ada = Kit::ref('member:ada');
        $kit->at('2026-12-10 12:00');

        $empty = $kit->quests->drawnToday($ada, 'elsewhere');
        self::assertInstanceOf(DrawnQuests::class, $empty);
        self::assertSame([], $empty->quests);
        self::assertSame(0, $empty->pooled);
        self::assertTrue($empty->isEmptyPool());

        $kit->at('2027-02-01 12:00');
        $closed = $kit->quests->drawnToday($ada, 'tonight');
        self::assertInstanceOf(DrawnQuests::class, $closed);
        self::assertSame([], $closed->quests);
        self::assertSame(5, $closed->pooled);
        self::assertSame(0, $closed->open);
        self::assertFalse($closed->isEmptyPool());
    }

    public function testTheDrawIsAmongTheQuestsOpenWhenTheDayStarts(): void
    {
        $utc = new DateTimeZone('UTC');
        $catalog = InMemoryCatalog::fromArray([
            'early' => ['daily' => true, 'pool' => 'tonight', 'steps' => self::PLAY],
            'late' => ['daily' => true, 'opens' => '2026-12-10 12:00', 'pool' => 'tonight', 'steps' => self::PLAY],
        ], new QuestReader('UTC'));
        $kit = new Kit($catalog, draw: new DailyDraw(new Rollover($utc), 'salt', ['tonight' => 2]));
        $ada = Kit::ref('member:ada');

        $kit->at('2026-12-10 13:00');
        self::assertSame(['early'], $kit->quests->drawnToday($ada, 'tonight')?->quests);
        self::assertSame(1, $kit->quests->drawnToday($ada, 'tonight')->open);

        $kit->at('2026-12-11 00:00');
        self::assertCount(2, $kit->quests->drawnToday($ada, 'tonight')->quests ?? []);
    }

    public function testAPoolTheDrawHasNoNumberForDrawsNone(): void
    {
        $kit = $this->drawing(1, pools: ['other' => 1]);
        $ada = Kit::ref('member:ada');
        $kit->at('2026-12-10 12:00');

        self::assertSame([], $kit->quests->drawnToday($ada, 'tonight')?->quests);
        self::assertSame(5, $kit->quests->drawnToday($ada, 'tonight')->open);
    }

    public function testWithoutADrawNoQuestOfAPoolCounts(): void
    {
        $kit = Kit::of(['q1' => ['daily' => true, 'pool' => 'tonight', 'steps' => [['verbs' => ['game.played']]]]]);
        $ada = Kit::ref('member:ada');

        $kit->record('g1', 'member:ada', 'game.played', '2026-12-10 12:00');

        self::assertSame([], $kit->recorder->completed);
        self::assertNull($kit->quests->drawnToday($ada, 'tonight'));
        self::assertSame([], $kit->quests->board($ada));
        self::assertFalse($kit->evaluator->drawn($kit->catalog->get('q1'), $ada, new DateTimeImmutable('2026-12-10 12:00 UTC')));
    }

    public function testARebuildReplaysTheSameDraws(): void
    {
        $kit = $this->drawing(2);

        foreach (range(1, 3) as $game) {
            $kit->record('g'.$game, 'member:ada', 'game.played', '2026-12-10 2'.$game.':00');
        }

        $before = $kit->completions->ofSubject(Kit::ref('member:ada'));
        $kit->projector->rebuild($kit->projection);

        self::assertEquals($before, $kit->completions->ofSubject(Kit::ref('member:ada')));
        self::assertCount(2, $kit->recorder->completed);
    }

    public function testAQuestOfNoPoolIsAlwaysDrawn(): void
    {
        $draw = new DailyDraw(new Rollover(new DateTimeZone('UTC')), 'salt', ['tonight' => 1]);
        $quest = new Quest('always', [new Step('play', new Scope(['game.played']))]);

        self::assertTrue($draw->isDrawn(InMemoryCatalog::fromArray([], new QuestReader()), $quest, Kit::ref('member:ada'), new DateTimeImmutable('2026-12-10 UTC')));
        self::assertSame(QuestKind::Personal, $quest->kind);
        self::assertNull($quest->pool);
    }

    /**
     * @return iterable<string, array{string, array<string, int>, string}>
     */
    public static function wrongDraws(): iterable
    {
        yield 'no salt' => ['', ['tonight' => 1], "The draw of the quests of the day needs the site's salt"];
        yield 'pool wrongly named' => ['salt', ['To night' => 1], '"To night" is not a pool code'];
        yield 'no quest a day' => ['salt', ['tonight' => 0], 'A member draws 1 to 50 quests of a pool a day; the pool "tonight" draws 0.'];
        yield 'too many quests a day' => ['salt', ['tonight' => 51], 'A member draws 1 to 50 quests of a pool a day; the pool "tonight" draws 51.'];
    }

    /**
     * @param array<string, int> $pools
     */
    #[DataProvider('wrongDraws')]
    public function testAWrongDrawIsRefused(string $salt, array $pools, string $message): void
    {
        $this->expectException(InvalidQuest::class);
        $this->expectExceptionMessageIsOrContains($message);

        new DailyDraw(new Rollover(new DateTimeZone('UTC')), $salt, $pools);
    }

    public function testAPoolSmallerThanItsNumberIsDrawnWhole(): void
    {
        $kit = $this->drawing(50);
        $kit->at('2026-12-10 12:00');

        self::assertCount(5, $kit->quests->drawnToday(Kit::ref('member:ada'), 'tonight')->quests ?? []);
    }

    /**
     * @return list<string> the quests q1 to q5 of Ada's pool on 2026-12-10, ranked under a key
     */
    private function order(string $key): array
    {
        $ranks = [];

        foreach (['q1', 'q2', 'q3', 'q4', 'q5'] as $code) {
            $ranks[$code] = hash_hmac('sha256', json_encode(['tonight', '2026-12-10', 'member:ada', $code], \JSON_THROW_ON_ERROR), $key);
        }

        asort($ranks, \SORT_STRING);

        return array_keys($ranks);
    }

    /**
     * A club whose day turns over at 04:00 in Toronto, five quests of the day in the pool `tonight` until the end of
     * January, and a quest of no pool.
     *
     * @param array<string, int>|null $pools
     */
    private function drawing(int $count, string $salt = 'salt', string $admission = 'automatic', ?array $pools = null): Kit
    {
        $definitions = ['always' => ['steps' => [['verbs' => ['book.read']]]]];

        foreach (range(1, 5) as $quest) {
            $definitions['q'.$quest] = ['daily' => ['at' => '04:00', 'timezone' => self::CLUB], 'closes' => '2027-01-31', 'pool' => 'tonight', 'admission' => $admission, 'steps' => self::PLAY];
        }

        $catalog = InMemoryCatalog::fromArray($definitions, new QuestReader(self::CLUB));

        return new Kit($catalog, draw: new DailyDraw(new Rollover(new DateTimeZone(self::CLUB), 4), $salt, $pools ?? ['tonight' => $count]));
    }
}
