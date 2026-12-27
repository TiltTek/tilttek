<?php

declare(strict_types=1);

namespace Tilttek\SeasonalEvents\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\SeasonalEvents\Bridge\Quests\SeasonQuestSchedule;
use Tilttek\SeasonalEvents\Content;
use Tilttek\SeasonalEvents\ContentKind;
use Tilttek\SeasonalEvents\Exception\InvalidSeason;
use Tilttek\SeasonalEvents\Multiplier;
use Tilttek\SeasonalEvents\Season;
use Tilttek\SeasonalEvents\SeasonalEvent;
use Tilttek\SeasonalEvents\SeasonalEvents;
use Tilttek\SeasonalEvents\SeasonReader;
use Tilttek\SeasonalEvents\SeasonSchedule;
use Tilttek\SeasonalEvents\Store\InMemorySeasonCatalogue;

#[CoversClass(Season::class)]
#[CoversClass(SeasonSchedule::class)]
#[CoversClass(SeasonalEvents::class)]
#[CoversClass(SeasonReader::class)]
final class LocalSeasonTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string}> a timezone, and when the season of two days starts and ends there
     */
    public static function clocks(): iterable
    {
        yield 'the first to start' => ['Pacific/Kiritimati', '2026-12-30T10:00:00+00:00', '2027-01-01T10:00:00+00:00'];
        yield 'Tokyo' => ['Asia/Tokyo', '2026-12-30T15:00:00+00:00', '2027-01-01T15:00:00+00:00'];
        yield 'the site' => ['America/Toronto', '2026-12-31T05:00:00+00:00', '2027-01-02T05:00:00+00:00'];
        yield 'the last to end' => ['Etc/GMT+12', '2026-12-31T12:00:00+00:00', '2027-01-02T12:00:00+00:00'];
    }

    #[DataProvider('clocks')]
    public function testALocalSeasonStartsAndEndsAtMidnightForEachMember(string $timezone, string $from, string $until): void
    {
        $zone = new DateTimeZone($timezone);
        $seasons = $this->seasons($from)->for($zone);
        $period = $seasons->next('new-year', $this->at($from)->modify('-1 day'));

        self::assertSame('2026-12-31', $period?->code);
        self::assertEquals([$this->at($from), $this->at($until)], [$period->from, $period->until]);
        self::assertTrue($seasons->at()->isOn('new-year'));
        self::assertFalse($seasons->at($this->at($from)->modify('-1 second'))->isOn('new-year'));
        self::assertTrue($seasons->at($this->at($until)->modify('-1 second'))->isOn('new-year'));
        self::assertFalse($seasons->at($this->at($until))->isOn('new-year'));
    }

    public function testThePortAnswersForTheMember(): void
    {
        $moment = '2027-01-01T06:00:00+00:00';
        $site = $this->seasons($moment);
        $tokyo = $site->for(new DateTimeZone('Asia/Tokyo'));
        $honolulu = $site->for(new DateTimeZone('Pacific/Honolulu'));
        $item = ResourceReference::fromString('item:paper-hat');

        self::assertSame([200, null], [$tokyo->multiplier('points')?->percent, $honolulu->multiplier('points')]);
        self::assertSame([true, false], [$tokyo->isActive(ContentKind::Item, $item), $honolulu->isActive(ContentKind::Item, $item)]);
        self::assertSame([], $tokyo->announced());
        self::assertSame('new-year:first-day:2026-12-31', $honolulu->announced()[0]->key());
        self::assertEquals($this->at('2027-01-01T10:00:00+00:00'), $honolulu->announced()[0]->from);
    }

    public function testWithoutAMemberALocalSeasonFollowsTheTimezoneOfItsSchedule(): void
    {
        $seasons = $this->seasons('2026-12-31T04:59:59+00:00');

        self::assertFalse($seasons->at()->isOn('new-year'));
        self::assertTrue($seasons->at($this->at('2026-12-31T05:00:00+00:00'))->isOn('new-year'));
        self::assertEquals($this->at('2026-12-31T05:00:00+00:00'), $seasons->next('new-year')?->from);
    }

    public function testASeasonThatIsNotLocalIsTheSameForAll(): void
    {
        $season = new Season('winter', SeasonSchedule::once('America/Toronto', '2026-12-15', '2026-12-20'));
        $seasons = new SeasonalEvents(new InMemorySeasonCatalogue([$season]), new MockClock($this->at('2026-12-15T04:59:59+00:00')));

        self::assertFalse($season->local);
        self::assertSame($season, $season->in(new DateTimeZone('Asia/Tokyo')));
        self::assertTrue($seasons->for(new DateTimeZone('Asia/Tokyo'))->at()->isQuiet());
        self::assertEquals($seasons->next('winter'), $seasons->for(new DateTimeZone('Asia/Tokyo'))->next('winter'));
        self::assertNull($seasons->for(new DateTimeZone('Asia/Tokyo'))->next('summer'));
    }

    public function testAQuestOfALocalSeasonKeepsItsCodeInEveryTimezone(): void
    {
        $season = $this->newYear();
        $moment = $this->at('2026-12-31T12:00:00+00:00');
        $tokyo = new SeasonQuestSchedule($season->in(new DateTimeZone('Asia/Tokyo')))->occurrenceAt($moment);
        $toronto = new SeasonQuestSchedule($season)->occurrenceAt($moment);

        self::assertTrue($season->in(new DateTimeZone('Asia/Tokyo'))->local);
        self::assertSame(['2026-12-31', '2026-12-31'], [$tokyo?->code, $toronto?->code]);
        self::assertEquals($this->at('2026-12-30T15:00:00+00:00'), $tokyo?->opensAt);
    }

    /**
     * The last time of a season ends with its rule on the same day everywhere, whether the rule ends on a day or at a
     * moment.
     */
    #[DataProvider('ends')]
    public function testTheEndOfARuleIsADayOfEachMember(string $until): void
    {
        $schedule = SeasonSchedule::yearly('America/Toronto', '2026-12-31', 2, 'FREQ=YEARLY;UNTIL='.$until.';BYMONTH=12;BYMONTHDAY=31');

        foreach (['Pacific/Kiritimati', 'America/Toronto', 'Pacific/Honolulu', 'Etc/GMT+12'] as $timezone) {
            $local = $schedule->in(new DateTimeZone($timezone));

            self::assertSame(['2026-12-31', '2027-12-31', '2028-12-31'], array_column($local->periods('2026-01-01', '2032-01-01'), 'code'), $timezone);
            self::assertSame($timezone, $local->timezone->getName());
            self::assertStringContainsString('BYMONTH=12', (string) $local->rule);
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function ends(): iterable
    {
        yield 'a day' => ['20281231'];
        yield 'the start of the last time at the site' => ['20281231T050000Z'];
        yield 'the end of that day at the site' => ['20290101T045959Z'];
    }

    public function testADefinitionSaysThatASeasonIsLocal(): void
    {
        $definition = ['id' => 'new-year', 'timezone' => 'America/Toronto', 'local' => true, 'once' => ['from' => '2026-12-31', 'through' => '2027-01-01']];
        $season = SeasonReader::season($definition);

        self::assertTrue($season->local);
        self::assertSame($definition + ['events' => []], array_filter(SeasonReader::write($season), static fn (mixed $value, string $key): bool => [] !== $value || 'events' === $key, \ARRAY_FILTER_USE_BOTH));
        self::assertFalse(SeasonReader::season(['local' => false] + $definition)->local);
        self::assertArrayNotHasKey('local', SeasonReader::write(SeasonReader::season(['local' => false] + $definition)));

        $this->expectException(InvalidSeason::class);
        $this->expectExceptionMessageIsOrContains('The "local" of the season "new-year" is true or false.');
        SeasonReader::season(['local' => 'yes'] + $definition);
    }

    private function newYear(): Season
    {
        return new Season('new-year', SeasonSchedule::yearly('America/Toronto', '2026-12-31', 2), [], [
            new SeasonalEvent('first-day', 2, 1, [Content::item('item:paper-hat')], new Multiplier('points', 200), 1),
        ], true);
    }

    private function seasons(string $now): SeasonalEvents
    {
        return new SeasonalEvents(new InMemorySeasonCatalogue([$this->newYear()]), new MockClock($this->at($now)));
    }

    private function at(string $moment): DateTimeImmutable
    {
        return new DateTimeImmutable($moment);
    }
}
