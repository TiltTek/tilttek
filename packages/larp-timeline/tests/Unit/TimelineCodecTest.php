<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpTimeline\Audience;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;
use Tilttek\LarpTimeline\Link;
use Tilttek\LarpTimeline\RevealTime;
use Tilttek\LarpTimeline\Tests\Unit\Fixture\World;
use Tilttek\LarpTimeline\Timeline;
use Tilttek\LarpTimeline\TimelineCodec;

#[CoversClass(TimelineCodec::class)]
#[CoversClass(InvalidLarpTimeline::class)]
final class TimelineCodecTest extends TestCase
{
    /**
     * @return array<mixed>
     */
    private function stored(): array
    {
        return [
            'version' => 1,
            'calendar' => 'reckoning',
            'entries' => [
                [
                    'id' => 'truce',
                    'title' => 'The truce of the passes',
                    'start' => '1420-04-15',
                    'end' => '..',
                    'audience' => 'everyone',
                    'reveal' => null,
                    'links' => ['plot:passes'],
                ],
                [
                    'id' => '42',
                    'title' => 'A reign',
                    'start' => '1412',
                    'end' => '',
                    'audience' => ['faction:north', 'character:42'],
                    'reveal' => ['at' => '2027-07-14T18:00:00Z', 'zone' => 'America/Toronto'],
                    'links' => [],
                ],
                [
                    'id' => 'old',
                    'title' => 'Before',
                    'start' => '',
                    'end' => '14XX?',
                    'audience' => 'team',
                    'reveal' => null,
                    'links' => [],
                ],
            ],
        ];
    }

    public function testATimelineIsWrittenAndReadBack(): void
    {
        $codec = new TimelineCodec();
        $timeline = $codec->fromArray($this->stored(), World::calendar());

        self::assertSame($this->stored(), $codec->toArray($timeline));
        self::assertSame(['truce', '42', 'old'], TimelineTest::ids($timeline->entriesAsAdded()));
        self::assertSame('..', $timeline->get('truce')->end->toString());
        self::assertSame('', $timeline->get('42')->end->toString());
        self::assertEquals(Audience::keys('faction:north', 'character:42'), $timeline->get('42')->audience);
        self::assertEquals(RevealTime::fromString('2027-07-14T18:00:00Z', 'America/Toronto'), $timeline->get('42')->revealAt);
        self::assertEquals([new Link('plot', 'passes')], $timeline->get('truce')->links);
        self::assertEquals(Audience::team(), $timeline->get('old')->audience);
    }

    public function testAnEmptyTimelineIsWrittenAndReadBack(): void
    {
        $codec = new TimelineCodec();
        $empty = ['version' => 1, 'calendar' => 'reckoning', 'entries' => []];

        self::assertSame($empty, $codec->toArray(Timeline::of(World::calendar())));
        self::assertSame(0, $codec->fromArray($empty, World::calendar())->count());
    }

    /**
     * @return iterable<string, array{callable(array<mixed>): array<mixed>, string}>
     */
    public static function refused(): iterable
    {
        yield 'a missing key' => [static fn (array $data): array => array_diff_key($data, ['entries' => true]), 'timeline: the keys are version, calendar, entries; missing entries.'];
        yield 'an unknown key' => [static fn (array $data): array => [...$data, 'extra' => 1], 'timeline: the keys are version, calendar, entries; unknown extra.'];
        yield 'an unknown numeric key' => [static fn (array $data): array => $data + [7 => 1], 'timeline: the keys are version, calendar, entries; unknown 7.'];
        yield 'another version' => [static fn (array $data): array => ['version' => 2] + $data, 'version: the stored form is version 1.'];
        yield 'a version as text' => [static fn (array $data): array => ['version' => '1'] + $data, 'version: the stored form is version 1.'];
        yield 'another calendar' => [static fn (array $data): array => ['calendar' => 'sparse'] + $data, 'calendar: the timeline is read with the calendar "reckoning".'];
        yield 'entries that are not a list' => [static fn (array $data): array => ['entries' => ['a' => []]] + $data, 'entries: a list of entries.'];
        yield 'entries as text' => [static fn (array $data): array => ['entries' => 'none'] + $data, 'entries: a list of entries.'];
        yield 'an entry that is not a map' => [static fn (array $data): array => self::entry($data, 1, null), 'entries[1]: an entry is a map.'];
        yield 'an entry with a missing key' => [static fn (array $data): array => self::entry($data, 1, ['id' => 'a']), 'entries[1]: the keys are id, title, start, end, audience, reveal, links; missing title, start, end, audience, reveal, links.'];
        yield 'an identifier that is not a text' => [static fn (array $data): array => self::change($data, 'id', 42), 'entries[0].id: a text.'];
        yield 'an identifier out of its shape' => [static fn (array $data): array => self::change($data, 'id', 'a b'), 'entries[0]: An entry identifier is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "a b" is not.'];
        yield 'a title that is not a text' => [static fn (array $data): array => self::change($data, 'title', 7), 'entries[0].title: a text.'];
        yield 'an unknown key too long to show' => [static fn (array $data): array => [...$data, str_repeat('k', 100) => 1], 'timeline: the keys are version, calendar, entries; unknown '.str_repeat('k', 79).'….'];
        yield 'a blank title' => [static fn (array $data): array => self::change($data, 'title', ' '), 'entries[0]: A title is a text of 1 to 200 characters, not blank.'];
        yield 'a start that is not a date' => [static fn (array $data): array => self::change($data, 'start', 'spring'), 'entries[0].start: "spring" is not a world date'];
        yield 'an end that is not a text' => [static fn (array $data): array => self::change($data, 'end', null), 'entries[0].end: a text.'];
        yield 'no dated bound' => [static fn (array $data): array => self::change(self::change($data, 'start', ''), 'end', '..'), 'entries[0]: Entry "truce" has at least one dated bound.'];
        yield 'an unknown audience' => [static fn (array $data): array => self::change($data, 'audience', 'players'), 'entries[0].audience: "everyone", "team" or a list of keys.'];
        yield 'an audience map' => [static fn (array $data): array => self::change($data, 'audience', ['a' => 'b']), 'entries[0].audience: "everyone", "team" or a list of keys.'];
        yield 'an audience key that is not a text' => [static fn (array $data): array => self::change($data, 'audience', [7]), 'entries[0].audience: a text.'];
        yield 'an audience key twice' => [static fn (array $data): array => self::change($data, 'audience', ['a', 'a']), 'entries[0].audience: An audience names each key once; "a" is named twice.'];
        yield 'an empty audience' => [static fn (array $data): array => self::change($data, 'audience', []), 'entries[0].audience: An audience names 1 to 50 keys; it names 0.'];
        yield 'a reveal as text' => [static fn (array $data): array => self::change($data, 'reveal', '2027-07-14T18:00:00Z'), 'entries[0].reveal: null or a map of "at" and "zone".'];
        yield 'a reveal without zone' => [static fn (array $data): array => self::change($data, 'reveal', ['at' => '2027-07-14T18:00:00Z']), 'entries[0].reveal: the keys are at, zone; missing zone.'];
        yield 'a reveal moment that does not read' => [static fn (array $data): array => self::change($data, 'reveal', ['at' => '2027-07-14 18:00', 'zone' => 'UTC']), 'entries[0].reveal: "2027-07-14 18:00" is not a moment in UTC'];
        yield 'a reveal moment that is not a text' => [static fn (array $data): array => self::change($data, 'reveal', ['at' => 1, 'zone' => 'UTC']), 'entries[0].reveal.at: a text.'];
        yield 'a reveal zone that is not a text' => [static fn (array $data): array => self::change($data, 'reveal', ['at' => '2027-07-14T18:00:00Z', 'zone' => 1]), 'entries[0].reveal.zone: a text.'];
        yield 'a reveal zone that is an abbreviation' => [static fn (array $data): array => self::change($data, 'reveal', ['at' => '2027-07-14T18:00:00Z', 'zone' => 'EST']), 'entries[0].reveal: "EST" is not a region'];
        yield 'links as text' => [static fn (array $data): array => self::change($data, 'links', 'plot:a'), 'entries[0].links: a list of "kind:id".'];
        yield 'links as a map' => [static fn (array $data): array => self::change($data, 'links', ['a' => 'plot:a']), 'entries[0].links: a list of "kind:id".'];
        yield 'a link that does not read' => [static fn (array $data): array => self::change($data, 'links', ['plot']), 'entries[0].links: A link is written "kind:id"; "plot" is not.'];
        yield 'a link that is not a text' => [static fn (array $data): array => self::change($data, 'links', [1]), 'entries[0].links: a text.'];
        yield 'a link twice' => [static fn (array $data): array => self::change($data, 'links', ['plot:a', 'plot:a']), 'entries[0]: Entry "truce" has each link once; "plot:a" is given twice.'];
        yield 'an identifier twice' => [static fn (array $data): array => self::change($data, 'id', '42'), 'A timeline holds each entry once; "42" is given twice.'];
        yield 'a date the calendar lacks' => [static fn (array $data): array => self::change($data, 'start', '1421-03-01'), 'Entry "truce": The calendar "reckoning" does not hold the world date 1421-03-01'];
    }

    /**
     * @param callable(array<mixed>): array<mixed> $change
     */
    #[DataProvider('refused')]
    public function testAStoredFormOutOfItsShapeIsRefusedWithItsPlace(callable $change, string $message): void
    {
        $this->expectException(InvalidLarpTimeline::class);
        $this->expectExceptionMessageIsOrContains($message);

        new TimelineCodec()->fromArray($change($this->stored()), World::calendar());
    }

    public function testTheMessageStartsWithThePlace(): void
    {
        try {
            new TimelineCodec()->fromArray(self::change($this->stored(), 'start', 'spring'), World::calendar());
            self::fail('A start that is not a date was read.');
        } catch (InvalidLarpTimeline $invalidLarpTimeline) {
            self::assertStringStartsWith('entries[0].start: "spring"', $invalidLarpTimeline->getMessage());
            self::assertInstanceOf(InvalidLarpTimeline::class, $invalidLarpTimeline->getPrevious());
        }

        try {
            new TimelineCodec()->fromArray(self::change($this->stored(), 'id', 42), World::calendar());
            self::fail('An identifier that is not a text was read.');
        } catch (InvalidLarpTimeline $invalidLarpTimeline) {
            self::assertSame('entries[0].id: a text.', $invalidLarpTimeline->getMessage());
            self::assertNull($invalidLarpTimeline->getPrevious());
        }
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private static function change(array $data, string $key, mixed $value): array
    {
        /** @var list<array<string, mixed>> $entries */
        $entries = $data['entries'];
        $entries[0][$key] = $value;
        $data['entries'] = $entries;

        return $data;
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private static function entry(array $data, int $index, mixed $value): array
    {
        /** @var list<mixed> $entries */
        $entries = $data['entries'];
        $entries[$index] = $value;
        $data['entries'] = $entries;

        return $data;
    }
}
