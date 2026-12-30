<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Tests\Unit;

use DateInterval;
use DateTimeZone;
use InvalidArgumentException;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\Activity\Entry;
use Tilttek\Activity\Filter;
use Tilttek\Activity\Journal;
use Tilttek\Activity\JournalObserver;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;
use Tilttek\LarpCheckin\ExperienceAward;
use Tilttek\LarpCheckin\Progression\ExperienceJournal;
use Tilttek\LarpCheckin\Progression\ExperienceReport;
use Tilttek\LarpCheckin\Progression\ExperienceSubject;
use Tilttek\LarpCheckin\Progression\ExperienceSubjects;
use Tilttek\Progression\Curve;
use Tilttek\Progression\Experience\ExperienceRule;
use Tilttek\Progression\ProgressionProjection;
use Tilttek\Progression\Store\InMemoryExperienceStore;
use Tilttek\Progression\Store\InMemoryMilestoneStore;
use Tilttek\Progression\Store\InMemoryStreakStore;
use Tilttek\Progression\Streak\StreakKeeper;
use Tilttek\Progression\Streak\StreakRules;
use Tilttek\Progression\Subject;
use Tilttek\Progression\Track;
use Tilttek\Progression\Tracks;

#[CoversClass(ExperienceJournal::class)]
#[CoversClass(ExperienceReport::class)]
#[CoversClass(ExperienceSubject::class)]
final class ExperienceJournalTest extends TestCase
{
    private MockClock $clock;

    private Journal $journal;

    private InMemoryExperienceStore $experience;

    protected function setUp(): void
    {
        $this->clock = new MockClock('2027-05-03 10:00:00 UTC');
        $this->experience = new InMemoryExperienceStore();
        $utc = new DateTimeZone('UTC');
        $rule = new ExperienceRule('games', [ExperienceJournal::VERB], 1);
        $tracks = new Tracks($utc, new Track('player', Curve::linear(10), [$rule]), new Track('character', Curve::linear(10), [$rule], Subject::Object));
        $projection = new ProgressionProjection($tracks, new StreakKeeper(new StreakRules($utc), new InMemoryStreakStore()), $this->experience, new InMemoryMilestoneStore(), $this->clock);
        $this->journal = new Journal(new InMemoryActivityLog(), $this->clock, observers: [new readonly class($projection) implements JournalObserver {
            public function __construct(private ProgressionProjection $projection)
            {
            }

            public function appended(Entry $entry): void
            {
                $this->projection->apply($entry);
            }
        }]);
    }

    public function testThePointsReachTheMemberAndTheirCharacterOnce(): void
    {
        $report = $this->writer()->record($this->award());

        self::assertSame(['p-ana', 'p-ben'], $report->recorded);
        self::assertSame([], $report->already);
        self::assertTrue($report->isSettled());

        $this->clock->modify('+1 day');
        $again = $this->writer()->record($this->award());

        self::assertSame([], $again->recorded);
        self::assertSame(['p-ana', 'p-ben'], $again->already);
        self::assertSame([3, 3, 3], [$this->total('player', 'member:ana'), $this->total('player', 'member:ben'), $this->total('character', 'character:wolf')]);

        $activity = $this->journal->read(0, 1)[0]->activity;
        self::assertSame(['member:ana', 'larp.attended', 'character:wolf', 3], [$activity->member->toString(), $activity->verb->value, $activity->object?->toString(), $activity->quantity]);
        self::assertSame('larp-checkin:'.hash('sha256', 'game:spring p-ana'), $activity->key->value);
        self::assertSame('2027-05-03 09:00:00', $activity->occurredAt->format('Y-m-d H:i:s'));
    }

    public function testOneActivityIsCancelledAloneAndForGood(): void
    {
        $writer = $this->writer();
        $writer->record($this->award());

        self::assertTrue($writer->cancel('game:spring', 'p-ana'));
        self::assertTrue($writer->cancel('game:spring', 'p-ana'));
        self::assertFalse($writer->cancel('game:summer', 'p-ana'));
        self::assertSame([0, 0, 3], [$this->total('player', 'member:ana'), $this->total('character', 'character:wolf'), $this->total('player', 'member:ben')]);

        $again = $writer->record($this->award());

        self::assertSame(['p-ana'], $again->cancelled);
        self::assertSame(['p-ben'], $again->already);
        self::assertSame(0, $this->total('player', 'member:ana'));
    }

    public function testEachGameBringsItsOwnPoints(): void
    {
        $this->writer()->record($this->award());
        $this->writer()->record($this->award('game:summer', 2));

        self::assertSame(5, $this->total('player', 'member:ana'));
    }

    public function testAParticipantWithoutASubjectIsReportedAndTheOthersReceiveTheirs(): void
    {
        $report = $this->writer(['p-ben' => new ExperienceSubject('member:ben')])->record($this->award());

        self::assertSame(['p-ben'], $report->recorded);
        self::assertSame(['p-ana'], $report->unmatched);
        self::assertFalse($report->isSettled());
    }

    public function testOtherPointsOrAnotherCharacterForTheSameGameConflictAndChangeNothing(): void
    {
        $this->writer()->record($this->award());

        $points = $this->writer()->record($this->award(points: 4));
        $character = $this->writer(['p-ana' => new ExperienceSubject('member:ana', 'character:owl'), 'p-ben' => new ExperienceSubject('member:ben')])->record($this->award());

        self::assertSame(['p-ana', 'p-ben'], $points->conflicting);
        self::assertFalse($points->isSettled());
        self::assertSame(['p-ana'], $character->conflicting);
        self::assertSame(['p-ben'], $character->already);
        self::assertSame([3, 0], [$this->total('player', 'member:ana'), $this->total('character', 'character:owl')]);
    }

    public function testAMalformedReferenceWritesNothing(): void
    {
        try {
            $this->writer(['p-ana' => new ExperienceSubject('member:ana'), 'p-ben' => new ExperienceSubject('ben')])->record($this->award());
            self::fail('A reference without a kind is refused.');
        } catch (InvalidArgumentException) {
            self::assertSame(0, $this->journal->totals(Filter::all())->count);
        }
    }

    public function testTheLongestIdentifiersHaveAKey(): void
    {
        $participant = str_repeat('p', 128);
        $award = ExperienceAward::of(str_repeat('g', 128), 1, 'member:dee', 'Spring.', $this->clock->now(), [$participant, '42']);

        self::assertSame([$participant, '42'], $this->writer([$participant => new ExperienceSubject('member:ana'), '42' => new ExperienceSubject('member:ben')])->record($award)->recorded);
        self::assertTrue($this->writer()->cancel(str_repeat('g', 128), $participant));
    }

    public function testACancellationReadsIdentifiersOnly(): void
    {
        $this->expectException(InvalidLarpCheckin::class);

        $this->writer()->cancel('game:spring p-ana', 'p');
    }

    public function testAParticipantIdentifierOfACancellationIsChecked(): void
    {
        $this->expectException(InvalidLarpCheckin::class);

        $this->writer()->cancel('game:spring', 'p ana');
    }

    private function award(string $event = 'game:spring', int $points = 3): ExperienceAward
    {
        return ExperienceAward::of($event, $points, 'member:dee', 'Spring.', $this->clock->now()->sub(new DateInterval('PT1H')), ['p-ana', 'p-ben']);
    }

    private function total(string $track, string $subject): int
    {
        return $this->experience->total($track, ResourceReference::fromString($subject), '');
    }

    /**
     * @param array<array-key, ExperienceSubject>|null $subjects
     */
    private function writer(?array $subjects = null): ExperienceJournal
    {
        $subjects ??= ['p-ana' => new ExperienceSubject('member:ana', 'character:wolf'), 'p-ben' => new ExperienceSubject('member:ben')];

        return new ExperienceJournal($this->journal, new readonly class($subjects) implements ExperienceSubjects {
            /**
             * @param array<array-key, ExperienceSubject> $subjects
             */
            public function __construct(private array $subjects)
            {
            }

            public function of(string $event, array $participants): array
            {
                return $this->subjects;
            }
        });
    }
}
