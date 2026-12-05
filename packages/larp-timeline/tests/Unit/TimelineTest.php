<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\FantasyCalendar\Day;
use Tilttek\LarpTimeline\Audience;
use Tilttek\LarpTimeline\Bound;
use Tilttek\LarpTimeline\Entry;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;
use Tilttek\LarpTimeline\Exception\UnknownEntry;
use Tilttek\LarpTimeline\Extent;
use Tilttek\LarpTimeline\Link;
use Tilttek\LarpTimeline\RevealTime;
use Tilttek\LarpTimeline\Status;
use Tilttek\LarpTimeline\Tests\Unit\Fixture\World;
use Tilttek\LarpTimeline\Timeline;
use Tilttek\LarpTimeline\Viewer;
use Tilttek\LarpTimeline\WorldDate;

#[CoversClass(Timeline::class)]
#[CoversClass(Extent::class)]
#[CoversClass(Status::class)]
#[CoversClass(UnknownEntry::class)]
#[CoversClass(InvalidLarpTimeline::class)]
final class TimelineTest extends TestCase
{
    public static function period(string $id, string $start, string $end): Entry
    {
        return Entry::period($id, 'Entry '.$id, Bound::fromString($start), Bound::fromString($end));
    }

    public function testATimelineHoldsItsEntriesByIdentifier(): void
    {
        $battle = Entry::event('battle', 'Battle', WorldDate::fromString('1420-04-15'));
        $timeline = Timeline::of(World::calendar(), $battle, self::period('42', '1420', '..'));

        self::assertSame(2, $timeline->count());
        self::assertSame($battle, $timeline->get('battle'));
        self::assertTrue($timeline->has('42'));
        self::assertFalse($timeline->has('43'));
        self::assertSame('42', $timeline->get('42')->id);
        self::assertSame(['battle', '42'], self::ids($timeline->entriesAsAdded()));
        self::assertSame('reckoning', $timeline->calendar->id);
    }

    public function testAnUnknownEntryIsNamed(): void
    {
        $this->expectException(UnknownEntry::class);
        $this->expectExceptionMessageIsOrContains('The timeline holds no entry "nope".');

        Timeline::of(World::calendar())->get('nope');
    }

    public function testAnEntryIsReplacedInItsPlaceOrAddedLast(): void
    {
        $timeline = Timeline::of(World::calendar(), self::period('a', '1420', '1421'), self::period('b', '1400', '1401'));
        $replaced = $timeline->with(self::period('a', '1300', '1301'));
        $added = $timeline->with(self::period('c', '1000', '1001'));

        self::assertSame(['a', 'b'], self::ids($replaced->entriesAsAdded()));
        self::assertSame('1300', $replaced->get('a')->start->toString());
        self::assertSame('1420', $timeline->get('a')->start->toString());
        self::assertSame(['a', 'b', 'c'], self::ids($added->entriesAsAdded()));
        self::assertSame(['b'], self::ids($timeline->without('a')->entriesAsAdded()));
        self::assertSame(2, $timeline->count());
    }

    public function testRemovingAnUnknownEntryIsRefused(): void
    {
        $this->expectException(UnknownEntry::class);

        Timeline::of(World::calendar())->without('nope');
    }

    public function testAnEntryIsHeldOnce(): void
    {
        $this->expectExceptionMessageIsOrContains('A timeline holds each entry once; "a" is given twice.');

        Timeline::of(World::calendar(), self::period('a', '1420', '1421'), self::period('a', '1400', '1401'));
    }

    public function testATimelineHoldsUpTo10000Entries(): void
    {
        $entries = array_map(static fn (int $i): Entry => Entry::event('e'.$i, 'E', WorldDate::inYear($i)), range(1, Timeline::MAX_ENTRIES));
        $full = Timeline::of(World::calendar(), ...$entries);

        self::assertSame(10_000, $full->count());
        self::assertSame(10_000, $full->with(Entry::event('e1', 'Again', WorldDate::inYear(1)))->count());

        try {
            $full->with(Entry::event('e10001', 'E', WorldDate::inYear(1)));
            self::fail('A 10 001st entry was added.');
        } catch (InvalidLarpTimeline $invalidLarpTimeline) {
            self::assertSame('A timeline holds at most 10000 entries; "e10001" does not fit.', $invalidLarpTimeline->getMessage());
        }

        $this->expectExceptionMessageIsOrContains('A timeline holds at most 10000 entries; it is given 10001.');

        Timeline::of(World::calendar(), ...[...$entries, Entry::event('e10001', 'E', WorldDate::inYear(1))]);
    }

    public function testAnEntryIsCheckedAgainstTheCalendar(): void
    {
        try {
            Timeline::of(World::calendar(), Entry::event('feast', 'Feast', WorldDate::fromString('1421-03')));
            self::fail('A month without days was accepted.');
        } catch (InvalidLarpTimeline $invalidLarpTimeline) {
            self::assertSame('Entry "feast": The month 3 of the year 1421 of the calendar "reckoning" has no days.', $invalidLarpTimeline->getMessage());
            self::assertInstanceOf(InvalidLarpTimeline::class, $invalidLarpTimeline->getPrevious());
        }

        $this->expectException(InvalidLarpTimeline::class);

        Timeline::of(World::calendar())->with(Entry::event('feast', 'Feast', WorldDate::fromString('1421-03')));
    }

    public function testAnEndBeforeEveryDayOfTheStartIsRefused(): void
    {
        $this->expectExceptionMessageIsOrContains('Entry "war" ends (1419) before it starts (1420-01).');

        Timeline::of(World::calendar(), self::period('war', '1420-01', '1419'));
    }

    public function testAnEndWithinABlurredStartIsAccepted(): void
    {
        $timeline = Timeline::of(World::calendar(), self::period('war', '142X', '1420-01-01'), self::period('day', '1420-01-01', '1420-01-01'));

        self::assertSame(2, $timeline->count());
    }

    public function testTheSpanRunsFromTheStartToTheEnd(): void
    {
        $calendar = World::calendar();
        $timeline = Timeline::of(
            $calendar,
            self::period('war', '1420', '1422-02'),
            self::period('truce', '1420-04-01', '..'),
            self::period('reign', '', '1412'),
        );

        $war = $timeline->span('war');
        $truce = $timeline->span('truce');
        $reign = $timeline->span('reign');

        self::assertSame([$calendar->day(1420, 1, 1)->number, $calendar->day(1422, 2, 30)->number], [$war->first->number, $war->last->number]);
        self::assertSame([$calendar->day(1420, 4, 1)->number, $calendar->day(1420, 4, 1)->number], [$truce->first->number, $truce->last->number]);
        self::assertSame([$calendar->day(1412, 1, 1)->number, $calendar->day(1412, 5, 30)->number], [$reign->first->number, $reign->last->number]);
    }

    public function testEntriesAreListedInTheOrderOfTheWorld(): void
    {
        $timeline = Timeline::of(
            World::calendar(),
            self::period('late', '1500', '1501'),
            self::period('long', '1420', '1430'),
            self::period('short', '1420', '1421'),
            self::period('ages', '..', '1000'),
            self::period('reign', '', '1450'),
            self::period('truce', '1420', '..'),
            self::period('twin', '1420', '1421'),
        );

        self::assertSame(['ages', 'short', 'twin', 'long', 'truce', 'reign', 'late'], self::ids($timeline->entries()));
    }

    /**
     * @return iterable<string, array{string, string, string, Status}>
     */
    public static function statuses(): iterable
    {
        yield 'before an exact start' => ['1420-01-10', '1420-02-01', '1420-01-09', Status::NotStarted];
        yield 'on an exact start' => ['1420-01-10', '1420-02-01', '1420-01-10', Status::Ongoing];
        yield 'on an exact end' => ['1420-01-10', '1420-02-01', '1420-02-01', Status::Ongoing];
        yield 'after an exact end' => ['1420-01-10', '1420-02-01', '1420-02-02', Status::Ended];
        yield 'on an exact event' => ['1420-01-10', '1420-01-10', '1420-01-10', Status::Ongoing];
        yield 'after an exact event' => ['1420-01-10', '1420-01-10', '1420-01-11', Status::Ended];
        yield 'before a blurred start' => ['1420', '1425', '1419-05-30', Status::NotStarted];
        yield 'on the first day of a blurred start' => ['1420', '1425', '1420-01-01', Status::MaybeStarted];
        yield 'on the last day of a blurred start' => ['1420', '1425', '1420-05-30', Status::MaybeStarted];
        yield 'within an approximate day' => ['1420-01-10~', '1425', '1420-01-10', Status::MaybeStarted];
        yield 'after a blurred start' => ['1420', '1425', '1421-01-01', Status::Ongoing];
        yield 'before a blurred end' => ['1420', '1425', '1424-05-30', Status::Ongoing];
        yield 'on the first day of a blurred end' => ['1420', '1425', '1425-01-01', Status::MaybeEnded];
        yield 'on the last day of a blurred end' => ['1420', '1425', '1425-05-30', Status::MaybeEnded];
        yield 'within an uncertain end' => ['1420', '1425-01-01?', '1425-01-01', Status::MaybeEnded];
        yield 'after a blurred end' => ['1420', '1425', '1426-01-01', Status::Ended];
        yield 'within a blurred event' => ['142X', '142X', '1425-01-01', Status::MaybeStarted];
        yield 'before an unknown start' => ['', '1425', '1300-01-01', Status::StartUnknown];
        yield 'within the end after an unknown start' => ['', '1425', '1425-01-01', Status::MaybeEnded];
        yield 'after the end after an unknown start' => ['', '1425', '1426-01-01', Status::Ended];
        yield 'before an exact end after an unknown start' => ['', '1425-01-01', '1425-01-01', Status::StartUnknown];
        yield 'before an open end' => ['1420', '..', '1300-01-01', Status::NotStarted];
        yield 'after the start of an open end' => ['1420', '..', '9999-01-01', Status::Ongoing];
        yield 'after the start of an unknown end' => ['1412', '', '9999-01-01', Status::EndUnknown];
        yield 'within the start of an unknown end' => ['1412', '', '1412-01-01', Status::MaybeStarted];
        yield 'after an open start' => ['..', '1000', '-5000-01-01', Status::Ongoing];
        yield 'after the end of an open start' => ['..', '1000', '1001-01-01', Status::Ended];
    }

    #[DataProvider('statuses')]
    public function testTheStatusOfAnEntryOnADay(string $start, string $end, string $day, Status $status): void
    {
        $calendar = World::calendar();
        $date = WorldDate::fromString($day);
        $entry = self::period('e', $start, $end);

        self::assertSame($status, Timeline::of($calendar, $entry)->statusOn('e', $calendar->day($date->year, $date->month, $date->day)));
    }

    public function testAStatusOnADayOfAnotherCalendarIsRefused(): void
    {
        $this->expectExceptionMessageIsOrContains('The timeline is dated in the calendar "reckoning"; a day of "sparse" is not one of its days.');

        Timeline::of(World::calendar(), self::period('e', '1420', '1421'))->statusOn('e', new Day('sparse', 0));
    }

    public function testTheEntriesOfARangeOfDays(): void
    {
        $calendar = World::calendar();
        $timeline = Timeline::of(
            $calendar,
            self::period('before', '1300', '1301'),
            self::period('touchesStart', '1300', '1420-01-01'),
            self::period('inside', '1420-02', '1420-02'),
            self::period('touchesEnd', '1420-05-30', '1500'),
            self::period('after', '1421-01-01', '1500'),
            self::period('ages', '..', '1000'),
            self::period('truce', '1000', '..'),
            self::period('reign', '', '1420'),
            self::period('lost', '1300', ''),
        );

        $ids = self::ids($timeline->between($calendar->day(1420, 1, 1), $calendar->day(1420, 5, 30)));

        self::assertSame(['truce', 'lost', 'touchesStart', 'reign', 'inside', 'touchesEnd'], $ids);
        self::assertSame(['truce', 'lost', 'before', 'touchesStart', 'reign'], self::ids($timeline->between($calendar->day(1300, 1, 1), $calendar->day(1300, 1, 1))));
    }

    public function testARangeThatEndsBeforeItStartsIsRefused(): void
    {
        $calendar = World::calendar();

        self::assertCount(1, Timeline::of($calendar, self::period('e', '1420-01-01', '1420-01-01'))->between($calendar->day(1420, 1, 1), $calendar->day(1420, 1, 1)));

        $this->expectException(InvalidLarpTimeline::class);

        Timeline::of($calendar)->between($calendar->day(1420, 1, 2), $calendar->day(1420, 1, 1));
    }

    public function testARangeOfAnotherCalendarIsRefused(): void
    {
        $calendar = World::calendar();

        $this->expectException(InvalidLarpTimeline::class);

        Timeline::of($calendar)->between($calendar->day(1420, 1, 1), new Day('sparse', 1));
    }

    public function testTheEntriesOfAPlotOrACharacter(): void
    {
        $ford = new Link('plot', 'ford');
        $timeline = Timeline::of(
            World::calendar(),
            self::period('late', '1500', '1501')->withLinks($ford),
            self::period('other', '1400', '1401')->withLinks(new Link('plot', 'passes')),
            self::period('early', '1420', '1421')->withLinks(new Link('character', '42'), $ford),
        );

        self::assertSame(['early', 'late'], self::ids($timeline->involving($ford)));
        self::assertSame([], $timeline->involving(new Link('plot', 'none')));
    }

    public function testTheEntriesAViewerReads(): void
    {
        $at = new DateTimeImmutable('2027-07-14 18:00:00 UTC');
        $timeline = Timeline::of(
            World::calendar(),
            self::period('public', '1500', '1501'),
            self::period('secret', '1400', '1401')->withAudience(Audience::team()),
            self::period('north', '1450', '1451')->withAudience(Audience::keys('faction:north')),
            self::period('later', '1300', '1301')->withRevealAt(RevealTime::fromString('2027-07-14T18:00:01Z')),
        );

        self::assertSame(['north', 'public'], self::ids($timeline->seenBy(Viewer::player('faction:north'), $at)));
        self::assertSame(['public'], self::ids($timeline->seenBy(Viewer::player(), $at)));
        self::assertSame(['later', 'secret', 'north', 'public'], self::ids($timeline->seenBy(Viewer::team(), $at)));
    }

    /**
     * @param list<Entry> $entries
     *
     * @return list<string>
     */
    public static function ids(array $entries): array
    {
        return array_map(static fn (Entry $entry): string => $entry->id, $entries);
    }
}
