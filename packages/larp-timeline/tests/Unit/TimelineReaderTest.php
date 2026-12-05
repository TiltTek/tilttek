<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\LarpTimeline\Audience;
use Tilttek\LarpTimeline\RevealTime;
use Tilttek\LarpTimeline\Tests\Unit\Fixture\World;
use Tilttek\LarpTimeline\Timeline;
use Tilttek\LarpTimeline\TimelineReader;
use Tilttek\LarpTimeline\Viewer;

#[CoversClass(TimelineReader::class)]
final class TimelineReaderTest extends TestCase
{
    private function timeline(): Timeline
    {
        return Timeline::of(
            World::calendar(),
            TimelineTest::period('public', '1500', '1501'),
            TimelineTest::period('north', '1450', '1451')->withAudience(Audience::keys('faction:north'))->withRevealAt(RevealTime::fromString('2027-07-14T20:00:00Z')),
            TimelineTest::period('evening', '1400', '1401')->withRevealAt(RevealTime::fromString('2027-07-14T19:00:00Z')),
            TimelineTest::period('noon', '1300', '1301')->withRevealAt(RevealTime::fromString('2027-07-14T12:00:00Z')),
            TimelineTest::period('secret', '1200', '1201')->withAudience(Audience::team())->withRevealAt(RevealTime::fromString('2027-07-14T18:30:00Z')),
        );
    }

    public function testAViewerReadsWhatIsRevealedNow(): void
    {
        $clock = new MockClock(new DateTimeImmutable('2027-07-14 19:00:00 UTC'));
        $reader = new TimelineReader($clock);

        self::assertSame(['noon', 'evening', 'public'], TimelineTest::ids($reader->seenBy($this->timeline(), Viewer::player('faction:north'))));

        $clock->modify('+1 hour');

        self::assertSame(['noon', 'evening', 'north', 'public'], TimelineTest::ids($reader->seenBy($this->timeline(), Viewer::player('faction:north'))));
    }

    public function testTheNextRevealIsTheEarliestToCome(): void
    {
        $clock = new MockClock(new DateTimeImmutable('2027-07-14 12:00:00 UTC'));
        $reader = new TimelineReader($clock);

        self::assertSame('2027-07-14T18:30:00Z', $reader->nextReveal($this->timeline())?->toString());
        self::assertSame('2027-07-14T19:00:00Z', $reader->nextReveal($this->timeline(), Viewer::player('faction:north'))?->toString());
        self::assertSame('2027-07-14T18:30:00Z', $reader->nextReveal($this->timeline(), Viewer::team())?->toString());

        $clock->modify('2027-07-14 19:00:00 UTC');

        self::assertSame('2027-07-14T20:00:00Z', $reader->nextReveal($this->timeline(), Viewer::player('faction:north'))?->toString());
        self::assertNull($reader->nextReveal($this->timeline(), Viewer::player()));

        $clock->modify('2027-07-14 20:00:00 UTC');

        self::assertNull($reader->nextReveal($this->timeline()));
    }

    public function testTheEarliestRevealWinsWhateverTheOrderOfTheEntries(): void
    {
        $reader = new TimelineReader(new MockClock(new DateTimeImmutable('2027-07-14 00:00:00 UTC')));
        $timeline = Timeline::of(
            World::calendar(),
            TimelineTest::period('b', '1300', '1301')->withRevealAt(RevealTime::fromString('2027-07-14T19:00:00Z')),
            TimelineTest::period('a', '1400', '1401')->withRevealAt(RevealTime::fromString('2027-07-14T18:00:00Z')),
            TimelineTest::period('c', '1500', '1501')->withRevealAt(RevealTime::fromString('2027-07-14T18:00:00Z')),
            TimelineTest::period('d', '1600', '1601')->withRevealAt(RevealTime::fromString('2027-07-14T20:00:00Z')),
        );

        self::assertSame('2027-07-14T18:00:00Z', $reader->nextReveal($timeline)?->toString());
    }

    public function testWhatWasRevealedSinceAMoment(): void
    {
        $reader = new TimelineReader(new MockClock(new DateTimeImmutable('2027-07-14 20:00:00 UTC')));
        $since = new DateTimeImmutable('2027-07-14 19:00:00 UTC');

        self::assertSame(['north'], TimelineTest::ids($reader->revealedSince($this->timeline(), Viewer::player('faction:north'), $since)));
        self::assertSame([], TimelineTest::ids($reader->revealedSince($this->timeline(), Viewer::player(), $since)));
        self::assertSame(['secret', 'evening', 'north'], TimelineTest::ids($reader->revealedSince($this->timeline(), Viewer::team(), new DateTimeImmutable('2027-07-14 18:00:00 UTC'))));
        self::assertSame(['evening'], TimelineTest::ids($reader->revealedSince($this->timeline(), Viewer::player(), new DateTimeImmutable('2027-07-14 18:59:59 UTC'))));
    }
}
