<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit\Criterion;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Activity\Activity;
use Tilttek\Badges\Criterion\Marker;
use Tilttek\Badges\Exception\InvalidBadge;

#[CoversClass(Marker::class)]
final class MarkerTest extends TestCase
{
    public function testTheSameValuesMakeTheSameMark(): void
    {
        $place = new Marker(['place']);
        $hall = $place->mark($this->activity(['place' => 'hall', 'event' => 'event:con']));

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/D', $hall ?? '');
        self::assertSame($hall, $place->mark($this->activity(['place' => 'hall', 'event' => 'event:fest'])));
        self::assertNotSame($hall, $place->mark($this->activity(['place' => 'garden'])));
        self::assertNull($place->mark($this->activity(['event' => 'event:con'])));
    }

    public function testTheMarkIsTheDigestOfEachTypeLengthAndValue(): void
    {
        $marker = new Marker(['?event', 'place', 'table']);

        self::assertSame(hash('sha256', 'null:0:;string:4:hall;int:2:12;'), $marker->mark($this->activity(['place' => 'hall', 'table' => 12])));
    }

    public function testValuesOfAnotherTypeOrSplitElsewhereDiffer(): void
    {
        $one = new Marker(['a']);
        self::assertCount(3, array_unique([$one->mark($this->activity(['a' => 1])), $one->mark($this->activity(['a' => '1'])), $one->mark($this->activity(['a' => true]))]));
        self::assertNotNull($one->mark($this->activity(['a' => false])));

        $two = new Marker(['a', 'b']);
        self::assertNotSame($two->mark($this->activity(['a' => 'x', 'b' => 'yz'])), $two->mark($this->activity(['a' => 'xy', 'b' => 'z'])));
        self::assertNotSame($two->mark($this->activity(['a' => 'x;string:1:y', 'b' => 'z'])), $two->mark($this->activity(['a' => 'x', 'b' => 'y;string:1:z'])));
        self::assertNull($two->mark($this->activity(['a' => 'x'])));
    }

    public function testAnOptionalEntryCountsItsAbsence(): void
    {
        $session = new Marker(['?event', '@object']);
        $table = ResourceReference::of('table', '1');

        $nowhere = $session->mark($this->activity([], $table));
        self::assertNotNull($nowhere);
        self::assertNotSame($nowhere, $session->mark($this->activity(['event' => 'event:con'], $table)));
        self::assertNotSame($nowhere, $session->mark($this->activity([], ResourceReference::of('table', '2'))));
        self::assertNull($session->mark($this->activity(['event' => 'event:con'])));
        self::assertNotNull(new Marker(['?@object'])->mark($this->activity([])));
    }

    public function testAWeekIsTheIsoWeekOfADay(): void
    {
        $week = new Marker(['week:day']);

        // The Sunday and the Monday of two weeks, then the turn of the year inside one.
        self::assertNotSame($week->mark($this->activity(['day' => '2027-03-07'])), $week->mark($this->activity(['day' => '2027-03-08'])));
        self::assertSame($week->mark($this->activity(['day' => '2026-12-31'])), $week->mark($this->activity(['day' => '2027-01-03'])));
        self::assertNotSame($week->mark($this->activity(['day' => '2026-01-01'])), $week->mark($this->activity(['day' => '2027-01-08'])));
        self::assertNull($week->mark($this->activity(['day' => '2027-02-30'])));
        self::assertNull($week->mark($this->activity(['day' => 'Monday'])));
        self::assertNull($week->mark($this->activity(['day' => 20270307])));
        self::assertNull($week->mark($this->activity([])));
    }

    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function wrongEntries(): iterable
    {
        $bounds = 'Different values are told apart by 1 to 8 entries, each named once.';
        yield 'none' => [[], $bounds];
        yield 'too many' => [['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i'], $bounds];
        yield 'twice' => [['place', 'place'], $bounds];

        foreach (['Place', '', '??place', 'x?place', 'month:day', '@member', 'week:@object', "place\n", 'a'.str_repeat('b', 64)] as $entry) {
            yield json_encode($entry, \JSON_THROW_ON_ERROR) => [[$entry], '"'.$entry.'" is not an entry to tell values apart by: the name of a context value, "week:" and that name, or "@object", after "?" when it may be missing.'];
        }
    }

    /**
     * @param list<string> $by
     */
    #[DataProvider('wrongEntries')]
    public function testAnEntryIsChecked(array $by, string $message): void
    {
        $this->expectExceptionObject(InvalidBadge::because($message));
        new Marker($by);
    }

    public function testEightEntriesAreRead(): void
    {
        self::assertCount(8, new Marker(['a', 'b', 'c', 'd', 'e', 'f', 'g', 'a'.str_repeat('b', 63)])->by);
    }

    /**
     * @param array<string, bool|int|string> $context
     */
    private function activity(array $context, ?ResourceReference $object = null): Activity
    {
        return Activity::of('k', 'member:1', 'attendance.recorded', new DateTimeImmutable('2027-03-05 15:00:00 UTC'), $object?->toString(), context: $context);
    }
}
