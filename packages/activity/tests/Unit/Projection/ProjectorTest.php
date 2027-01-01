<?php

declare(strict_types=1);

namespace Tilttek\Activity\Tests\Unit\Projection;

use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Exception\InvalidActivity;
use Tilttek\Activity\Exception\InvalidProjection;
use Tilttek\Activity\Exception\UnknownProjection;
use Tilttek\Activity\Filter;
use Tilttek\Activity\IdempotencyKey;
use Tilttek\Activity\Journal;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\Activity\OutOfPlayMembers;
use Tilttek\Activity\Projection\Checkpoints;
use Tilttek\Activity\Projection\InMemoryCheckpoints;
use Tilttek\Activity\Projection\LiveProjections;
use Tilttek\Activity\Projection\Projections;
use Tilttek\Activity\Projection\Projector;
use Tilttek\Activity\Projection\RebuildMark;
use Tilttek\Activity\Tests\Unit\Fixture\Clock;
use Tilttek\Activity\Tests\Unit\Fixture\Counter;
use Tilttek\Activity\Tests\Unit\Fixture\ReplayWitness;

#[CoversClass(Projector::class)]
#[CoversClass(RebuildMark::class)]
#[CoversClass(Projections::class)]
#[CoversClass(LiveProjections::class)]
#[CoversClass(InMemoryCheckpoints::class)]
#[CoversClass(InvalidProjection::class)]
#[CoversClass(UnknownProjection::class)]
final class ProjectorTest extends TestCase
{
    private InMemoryActivityLog $log;

    private InMemoryCheckpoints $checkpoints;

    protected function setUp(): void
    {
        $this->log = new InMemoryActivityLog();
        $this->checkpoints = new InMemoryCheckpoints();
    }

    public function testAProjectionCatchesUpInBatches(): void
    {
        foreach (range(1, 5) as $i) {
            $this->append('k'.$i, 'member:'.($i % 2), 'game.played', $i);
        }

        $counter = new Counter();
        $projector = new Projector($this->log, $this->checkpoints, 2);
        self::assertSame(0, $this->checkpoints->position('counter'));
        self::assertSame(5, $projector->lag($counter));

        self::assertSame(5, $projector->catchUp($counter));
        self::assertSame([1, 2, 3, 4, 5], $counter->applied);
        self::assertSame(['member:1' => 9, 'member:0' => 6], $counter->totals);
        self::assertSame(5, $this->checkpoints->position('counter'));
        self::assertSame(0, $projector->lag($counter));

        self::assertSame(0, $projector->catchUp($counter));
        $this->append('k6', 'member:0', 'game.played', 6);
        $this->log->cancel(IdempotencyKey::fromString('k1'), new DateTimeImmutable());
        self::assertSame(2, $projector->lag($counter));
        self::assertSame(2, $projector->catchUp($counter));
        self::assertSame([1, 2, 3, 4, 5, 6, 7], $counter->applied);
        self::assertSame(['member:1' => 8, 'member:0' => 12], $counter->totals);
    }

    public function testTheEntriesOfAMemberOutOfPlayAreNotHandedToProjections(): void
    {
        $this->append('k1', 'member:1', 'game.played', 2);
        $this->append('k2', 'member:staff', 'game.played', 3);
        $this->append('k3', 'member:1', 'game.played', 4);
        $this->append('k4', 'member:staff', 'game.played', 5);

        $counter = new Counter();
        $projector = new Projector($this->log, $this->checkpoints, 1, OutOfPlayMembers::of(['member:staff']));
        self::assertSame(2, $projector->catchUp($counter));
        self::assertSame([1, 3], $counter->applied);
        self::assertSame(['member:1' => 6], $counter->totals);
        self::assertSame(4, $this->checkpoints->position('counter'));

        $rebuilt = new Counter('rebuilt');
        self::assertSame(2, $projector->rebuild($rebuilt));
        self::assertSame([1, 3], $rebuilt->applied);

        // In one batch, an entry out of play does not stop the next ones.
        $batched = new Counter('batched');
        self::assertSame(2, new Projector($this->log, $this->checkpoints, 10, OutOfPlayMembers::of(['member:staff']))->rebuild($batched));
        self::assertSame([1, 3], $batched->applied);
    }

    public function testABatchThatEndsTheJournalExactlyIsFollowedByAnEmptyOne(): void
    {
        foreach (range(1, 4) as $i) {
            $this->append('k'.$i, 'member:1', 'game.played');
        }

        $counter = new Counter();
        self::assertSame(4, new Projector($this->log, $this->checkpoints, 2)->catchUp($counter));
        self::assertSame(4, $this->checkpoints->position('counter'));
        self::assertSame(4, new Projector($this->log, $this->checkpoints, 4)->catchUp(new Counter('other')));
    }

    public function testEntriesTheFilterLeavesOutMoveTheCheckpoint(): void
    {
        $this->append('a', 'member:1', 'game.played');
        $this->append('b', 'member:1', 'news.read');
        $this->append('c', 'member:1', 'news.read');

        $counter = new Counter('games', Filter::all()->verbs('game.*'));
        $projector = new Projector($this->log, $this->checkpoints, 1);
        self::assertSame(1, $projector->catchUp($counter));
        self::assertSame([1], $counter->applied);
        self::assertSame(3, $this->checkpoints->position('games'));

        $this->append('d', 'member:1', 'news.read');
        $this->append('e', 'member:1', 'game.won');
        self::assertSame(1, $projector->catchUp($counter));
        self::assertSame([1, 5], $counter->applied);
        self::assertSame(5, $this->checkpoints->position('games'));
    }

    public function testAFailureKeepsTheCheckpointBeforeTheFailedBatch(): void
    {
        foreach (range(1, 5) as $i) {
            $this->append('k'.$i, 'member:1', 'game.played');
        }

        $counter = new Counter();
        $counter->failOn = 4;

        $projector = new Projector($this->log, $this->checkpoints, 2);

        try {
            $projector->catchUp($counter);
            self::fail('The failure was swallowed.');
        } catch (RuntimeException) {
        }

        self::assertSame(2, $this->checkpoints->position('counter'));
        $counter->failOn = null;
        self::assertSame(3, $projector->catchUp($counter));
        self::assertSame([1, 2, 3, 3, 4, 5], $counter->applied);
    }

    public function testARebuildReplaysTheJournalOrAPeriodOfIt(): void
    {
        $this->append('a', 'member:1', 'game.played', 1, '2026-10-01');
        $this->append('b', 'member:1', 'game.played', 2, '2026-11-01');
        $this->append('c', 'member:1', 'game.played', 4, '2026-11-02');

        $counter = new Counter();
        $projector = new Projector($this->log, $this->checkpoints);
        $projector->catchUp($counter);

        $counter->applied = [];

        self::assertSame(3, $projector->rebuild($counter));
        self::assertSame([null], $counter->resets);
        self::assertSame([1, 2, 3], $counter->applied);
        self::assertSame(['member:1' => 7], $counter->totals);
        self::assertSame(3, $this->checkpoints->position('counter'));

        $counter->applied = [];
        self::assertSame(2, $projector->rebuild($counter, new DateTimeImmutable('2026-11-01 00:00:00 UTC')));
        self::assertSame([null, '2026-11-01'], $counter->resets);
        self::assertSame([2, 3], $counter->applied);
        self::assertSame(3, $this->checkpoints->position('counter'));
    }

    public function testARebuildStoppedInItsFirstBatchIsTakenUpByTheNextCatchUp(): void
    {
        foreach (range(1, 3) as $i) {
            $this->append('k'.$i, 'member:1', 'game.played');
        }

        $counter = new Counter();
        $projector = new Projector($this->log, $this->checkpoints);
        $projector->catchUp($counter);

        $counter->failOn = 1;
        $this->fails(static fn (): int => $projector->rebuild($counter));

        self::assertSame(3, $projector->lag($counter));
        self::assertTrue($projector->behind($counter, 3));

        $counter->failOn = null;
        $counter->applied = [];
        self::assertSame(3, $projector->catchUp($counter));
        self::assertSame([1, 2, 3], $counter->applied);
        self::assertSame(['member:1' => 3], $counter->totals);
        self::assertSame([null], $counter->resets);
        self::assertSame(0, $projector->lag($counter));
        self::assertSame(0, $projector->catchUp($counter));
    }

    public function testARebuildOfAPeriodStoppedHalfwayGoesOnWithThePeriodAlone(): void
    {
        $this->append('a', 'member:1', 'game.played', 1, '2026-11-01');
        $this->append('b', 'member:1', 'game.played', 2, '2026-11-02');
        $this->append('c', 'member:1', 'game.played', 4, '2026-10-01');
        $this->append('d', 'member:1', 'game.played', 8, '2026-11-03');

        $counter = new Counter();
        $projector = new Projector($this->log, $this->checkpoints, 1);
        $projector->catchUp($counter);

        $counter->applied = [];
        $counter->failOn = 4;
        $this->fails(static fn (): int => $projector->rebuild($counter, new DateTimeImmutable('2026-11-01 00:00:00 UTC')));
        self::assertSame(2, $this->checkpoints->position('counter'));

        // Written before the rebuild is taken up: an older activity, and the cancellation of one.
        $this->append('e', 'member:1', 'game.played', 16, '2026-10-02');
        $this->log->cancel(IdempotencyKey::fromString('c'), new DateTimeImmutable());

        $counter->failOn = null;
        self::assertSame(3, $projector->catchUp($counter));
        self::assertSame([1, 2, 4, 5, 6], $counter->applied);
        self::assertSame(['2026-11-01'], $counter->resets);
        self::assertSame(6, $this->checkpoints->position('counter'));

        $this->append('f', 'member:1', 'game.played', 1, '2026-10-03');
        self::assertSame(1, $projector->catchUp($counter));
    }

    public function testAProjectionIsToldTheReplayIsOverBeforeWhatWasWrittenSince(): void
    {
        $this->append('a', 'member:1', 'game.played');
        $this->append('b', 'member:1', 'game.played');
        $projector = new Projector($this->log, $this->checkpoints, 1);
        $witness = new ReplayWitness();
        $projector->catchUp($witness);
        self::assertSame([1, 2], $witness->seen);

        $witness->seen = [];
        $witness->during = function (): void {
            $this->append('c', 'member:1', 'game.played');
        };
        self::assertSame(3, $projector->rebuild($witness));
        self::assertSame(['reset', 1, 2, 'replayed', 3], $witness->seen);
    }

    public function testARebuildTakenUpIsToldOver(): void
    {
        $this->append('a', 'member:1', 'game.played');
        $this->append('b', 'member:1', 'game.played');
        $projector = new Projector($this->log, $this->checkpoints, 1);
        $witness = new ReplayWitness(static fn (): never => throw new RuntimeException('Stopped.'));
        $this->fails(static fn (): int => $projector->rebuild($witness));
        $projector->catchUp($witness);
        $projector->catchUp($witness);

        self::assertSame(['reset', 1, 1, 2, 'replayed'], $witness->seen);
    }

    public function testAFailureAtTheEndOfTheReplayDoesNotStartItAgain(): void
    {
        $this->append('a', 'member:1', 'game.played');
        $projector = new Projector($this->log, $this->checkpoints);
        $witness = new ReplayWitness(function (): void {
            $this->append('b', 'member:1', 'game.played');
        });
        $witness->fails = true;
        $this->fails(static fn (): int => $projector->rebuild($witness));
        self::assertSame(1, $projector->catchUp($witness));

        self::assertSame(['reset', 1, 'replayed', 2], $witness->seen);
    }

    public function testARebuildStoppedInItsResetIsResetAgain(): void
    {
        $this->append('a', 'member:1', 'game.played', 1, '2026-10-01');
        $this->append('b', 'member:1', 'game.played', 2, '2026-11-01');

        $counter = new Counter();
        $projector = new Projector($this->log, $this->checkpoints);
        $projector->catchUp($counter);

        $counter->applied = [];
        $counter->failOnReset = true;
        $this->fails(static fn (): int => $projector->rebuild($counter, new DateTimeImmutable('2026-11-01 00:00:00 UTC')));
        self::assertSame(2, $projector->lag($counter));

        $counter->failOnReset = false;
        self::assertSame(1, $projector->catchUp($counter));
        self::assertSame([2], $counter->applied);
        self::assertSame(['2026-11-01', '2026-11-01'], $counter->resets);
    }

    /**
     * @return iterable<string, array{?string, ?string, ?string, list<int>}> the start of the rebuild stopped, the one of
     *                                                                       the next, the one that wins, what is applied
     */
    public static function starts(): iterable
    {
        yield 'everything, then a period' => [null, '2026-11-01', null, [1, 2, 3]];
        yield 'a period, then a shorter one' => ['2026-11-01', '2026-12-01', '2026-11-01', [2, 3]];
        yield 'a period, then a longer one' => ['2026-12-01', '2026-11-01', '2026-11-01', [2, 3]];
        yield 'a period, then everything' => ['2026-11-01', null, null, [1, 2, 3]];
        yield 'everything, then a start before the moments of a journal' => [null, '1969-12-31', null, [1, 2, 3]];
        yield 'a start before the moments of a journal' => ['1969-12-31', '2026-11-01', null, [1, 2, 3]];
    }

    /**
     * @param list<int> $applied
     */
    #[DataProvider('starts')]
    public function testARebuildAfterOneStoppedHalfwayKeepsTheEarlierStart(?string $stopped, ?string $asked, ?string $kept, array $applied): void
    {
        $this->append('a', 'member:1', 'game.played', 1, '2026-10-01');
        $this->append('b', 'member:1', 'game.played', 2, '2026-11-01');
        $this->append('c', 'member:1', 'game.played', 4, '2026-12-01');

        $projector = new Projector($this->log, $this->checkpoints);
        $moment = static fn (?string $day): ?DateTimeImmutable => null === $day ? null : new DateTimeImmutable($day.' 00:00:00 UTC');

        $counter = new Counter();
        $projector->catchUp($counter);
        $counter->failOn = 3;
        $this->fails(static fn (): int => $projector->rebuild($counter, $moment($stopped)));

        $counter->failOn = null;
        $counter->applied = [];

        self::assertSame(\count($applied), $projector->rebuild($counter, $moment($asked)));
        self::assertSame($applied, $counter->applied);
        self::assertSame([$stopped, $kept], $counter->resets);
    }

    public function testARebuildFromADateHandsACancellationNotSeenYetWhateverItsDate(): void
    {
        $this->append('a', 'member:1', 'game.played', 1, '2026-10-31');
        $this->append('b', 'member:1', 'game.played', 2, '2026-11-01');

        $projector = new Projector($this->log, $this->checkpoints);
        $counter = new Counter();
        $projector->catchUp($counter);
        $counter->applied = [];
        $this->log->cancel(IdempotencyKey::fromString('a'), new DateTimeImmutable());

        self::assertSame(2, $projector->rebuild($counter, new DateTimeImmutable('2026-11-01 00:00:00 UTC')));
        self::assertSame([2, 3], $counter->applied);
        self::assertSame(0, $projector->lag($counter));
    }

    public function testARebuildFromADateHandsAnOlderActivityWrittenLate(): void
    {
        $this->append('a', 'member:1', 'game.played', 1, '2026-11-01');

        $projector = new Projector($this->log, $this->checkpoints);
        $counter = new Counter();
        $projector->catchUp($counter);
        $counter->applied = [];
        $this->append('b', 'member:1', 'game.played', 2, '2026-10-31');

        self::assertSame(2, $projector->rebuild($counter, new DateTimeImmutable('2026-11-01 00:00:00 UTC')));
        self::assertSame([1, 2], $counter->applied);
    }

    public function testAProjectionThatHasSeenNothingReadsTheWholeJournal(): void
    {
        $this->append('a', 'member:1', 'game.played', 1, '2026-10-31');
        $this->append('b', 'member:1', 'game.played', 2, '2026-11-01');

        $counter = new Counter();
        self::assertSame(2, new Projector($this->log, $this->checkpoints)->rebuild($counter, new DateTimeImmutable('2026-11-01 00:00:00 UTC')));
        self::assertSame([1, 2], $counter->applied);
    }

    public function testARebuildAskedAfterOneStoppedKeepsWhatHadBeenSeenBeforeBoth(): void
    {
        $this->append('a', 'member:1', 'game.played', 1, '2026-10-01');
        $this->append('b', 'member:1', 'game.played', 2, '2026-11-01');

        $projector = new Projector($this->log, $this->checkpoints);
        $counter = new Counter();
        $projector->catchUp($counter);
        $counter->applied = [];
        $counter->failOn = 2;
        $this->fails(static fn (): int => $projector->rebuild($counter, new DateTimeImmutable('2026-11-01 00:00:00 UTC')));
        $this->append('c', 'member:1', 'game.played', 4, '2026-10-02');
        $counter->failOn = null;

        self::assertSame(2, $projector->rebuild($counter, new DateTimeImmutable('2026-11-15 00:00:00 UTC')));
        self::assertSame([2, 3], $counter->applied);
    }

    /**
     * The entries not seen yet are part of a full replay: the projection announces once what both changed.
     */
    public function testARebuildOfEverythingIsOverAfterTheEntriesNotSeenYet(): void
    {
        $this->append('a', 'member:1', 'game.played');
        $projector = new Projector($this->log, $this->checkpoints);
        $witness = new ReplayWitness();
        $projector->catchUp($witness);
        $this->append('b', 'member:1', 'game.played');
        $witness->seen = [];

        $projector->rebuild($witness);
        self::assertSame(['reset', 1, 2, 'replayed'], $witness->seen);
    }

    public function testTheStartOfARebuildIsReadToTheSecond(): void
    {
        $this->append('a', 'member:1', 'game.played', 1, '2026-11-01');
        $projector = new Projector($this->log, $this->checkpoints);
        $witness = new ReplayWitness();
        $projector->catchUp($witness);
        $projector->rebuild($witness, new DateTimeImmutable('2026-11-01 00:00:00.5 UTC'));

        self::assertEquals([new DateTimeImmutable('2026-11-01 00:00:00 UTC')], $witness->starts);
        self::assertSame([1, 'reset', 1, 'replayed'], $witness->seen);
    }

    /**
     * The older entry sits before a recent one: a resumed rebuild that read past its end would jump over it.
     */
    public function testAResumedRebuildStopsWhereItWasToEnd(): void
    {
        $this->append('a', 'member:1', 'game.played', 1, '2026-11-01');

        $projector = new Projector($this->log, $this->checkpoints);
        $counter = new Counter();
        $projector->catchUp($counter);
        $counter->applied = [];
        $counter->failOn = 1;
        $this->fails(static fn (): int => $projector->rebuild($counter, new DateTimeImmutable('2026-11-01 00:00:00 UTC')));

        $this->append('b', 'member:1', 'game.played', 2, '2026-10-01');
        $this->append('c', 'member:1', 'game.played', 4, '2026-11-02');
        $counter->failOn = null;

        self::assertSame(3, $projector->catchUp($counter));
        self::assertSame([1, 2, 3], $counter->applied);
    }

    public function testARebuildStoppedInTheSameSecondCountsAsTheEarlierOne(): void
    {
        $this->append('a', 'member:1', 'game.played', 1, '2026-11-01');

        $projector = new Projector($this->log, $this->checkpoints);
        $counter = new Counter();
        $projector->catchUp($counter);
        $counter->applied = [];
        $counter->failOn = 1;
        $this->fails(static fn (): int => $projector->rebuild($counter, new DateTimeImmutable('2026-11-01 00:00:00 UTC')));

        $counter->failOn = null;
        $projector->rebuild($counter, new DateTimeImmutable('2026-11-01 00:00:00.5 UTC'));

        self::assertSame(['2026-11-01', '2026-11-01'], $counter->resets);
        self::assertSame([1], $counter->applied);
    }

    public function testTheMarkOfARebuildFitsUnderTheLongestNameAndNoOther(): void
    {
        $saved = [];
        $checkpoints = new class($saved) implements Checkpoints {
            /**
             * @param array<string, int> $saved
             */
            public function __construct(private array &$saved)
            {
            }

            public function position(string $projection): int
            {
                return $this->saved[$projection] ?? 0;
            }

            public function save(string $projection, int $position): void
            {
                $this->saved[$projection] = $position;
            }
        };
        $this->append('a', 'member:1', 'game.played');

        foreach ([str_repeat('a', 64), str_repeat('a', 63)] as $name) {
            new Projector($this->log, $checkpoints)->rebuild(new Counter($name));
        }

        self::assertCount(6, $saved);

        foreach ($saved as $name => $position) {
            self::assertSame(str_starts_with($name, '#since:') ? 0 : 1, min(1, $position), $name);
            self::assertLessThanOrEqual(64, \strlen($name));
            self::assertMatchesRegularExpression('/^(a{63,64}|#(since|end):[0-9a-f]{32})$/D', $name);
        }
    }

    public function testARebuildKeepsTheLaterOfTwoStarts(): void
    {
        $this->append('a', 'member:1', 'game.played', 1, '2026-10-01');
        $this->append('b', 'member:1', 'game.played', 2, '2026-11-01');
        $this->append('c', 'member:1', 'game.played', 4, '2026-11-02');
        $projector = new Projector($this->log, $this->checkpoints);

        $late = new Counter('late', Filter::all()->since(new DateTimeImmutable('2026-11-02 00:00:00 UTC')));
        $projector->catchUp($late);
        $late->applied = [];
        self::assertSame(1, $projector->rebuild($late, new DateTimeImmutable('2026-10-15 00:00:00 UTC')));
        self::assertSame([3], $late->applied);

        $early = new Counter('early', Filter::all()->since(new DateTimeImmutable('2026-10-15 00:00:00 UTC')));
        $projector->catchUp($early);
        $early->applied = [];
        self::assertSame(1, $projector->rebuild($early, new DateTimeImmutable('2026-11-02 00:00:00 UTC')));
        self::assertSame([3], $early->applied);

        $same = new Counter('same', Filter::all()->since(new DateTimeImmutable('2026-11-01 00:00:00 UTC')));
        $projector->catchUp($same);
        self::assertSame(2, $projector->rebuild($same, new DateTimeImmutable('2026-11-01 00:00:00 UTC')));
    }

    public function testTheDefaultBatchHoldsFiveHundredEntries(): void
    {
        foreach (range(1, 501) as $i) {
            $this->append('k'.$i, 'member:1', 'game.played');
        }

        $counter = new Counter();
        $counter->failOn = 501;

        try {
            new Projector($this->log, $this->checkpoints)->catchUp($counter);
            self::fail('The failure was swallowed.');
        } catch (RuntimeException) {
        }

        self::assertSame(500, $this->checkpoints->position('counter'));
    }

    public function testTheBatchSizeIsAtLeastOne(): void
    {
        self::assertSame(0, new Projector($this->log, $this->checkpoints, 1)->catchUp(new Counter()));

        $this->expectException(InvalidActivity::class);
        $this->expectExceptionMessageIsOrContains('A batch holds at least one entry; 0 is not a batch size.');

        new Projector($this->log, $this->checkpoints, 0);
    }

    public function testTheLagIsNeverNegative(): void
    {
        $this->checkpoints->save('counter', 10);

        self::assertSame(0, new Projector($this->log, $this->checkpoints)->lag(new Counter()));
    }

    public function testProjectionsAreFoundByNameAndSorted(): void
    {
        $points = new Counter('points');
        $badges = new Counter('badges.progress');
        $projections = new Projections(['x' => $points, 'y' => $badges]);

        self::assertSame([$badges, $points], $projections->all());
        self::assertSame($points, $projections->get('points'));
        self::assertSame([], new Projections()->all());
        self::assertCount(2, new Projections([new Counter('a'), new Counter(str_repeat('a', 64))])->all());

        $this->expectException(UnknownProjection::class);
        $this->expectExceptionMessageIsOrContains('No projection is named "quests".');

        $projections->get('quests');
    }

    public function testTwoProjectionsCannotShareAName(): void
    {
        $this->expectException(InvalidProjection::class);
        $this->expectExceptionMessageIsOrContains('Two projections are named "points".');

        new Projections([new Counter('points'), new Counter('points')]);
    }

    public function testAProjectionNameIsChecked(): void
    {
        foreach (['Points', '1points', 'points!', '', str_repeat('a', 65), "points\n"] as $name) {
            try {
                new Projections([new Counter($name)]);
                self::fail('The name "'.$name.'" was accepted.');
            } catch (InvalidProjection $exception) {
                self::assertSame('"'.$name.'" is not a projection name: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.', $exception->getMessage());
            }
        }
    }

    public function testLiveProjectionsFollowTheJournal(): void
    {
        $games = new Counter('games', Filter::all()->verbs('game.*'));
        $all = new Counter('all');
        $projector = new Projector($this->log, $this->checkpoints);
        $journal = new Journal($this->log, new Clock(), observers: [new LiveProjections($projector, new Projections([$games, $all]))]);

        $journal->record(Activity::of('a', 'member:1', 'game.played', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $journal->record(Activity::of('b', 'member:1', 'news.read', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        self::assertSame([1], $games->applied);
        self::assertSame([1, 2], $all->applied);
        self::assertSame(1, $this->checkpoints->position('games'));
        self::assertSame(2, $this->checkpoints->position('all'));

        $journal->cancel('a');
        self::assertSame([1, 3], $games->applied);
        self::assertSame([1, 2, 3], $all->applied);
    }

    public function testAFailedLiveProjectionIsCaughtUpWhenTheSameGestureIsRecordedAgain(): void
    {
        $games = new Counter('games', Filter::all()->verbs('game.*'));
        $all = new Counter('all');
        $games->failOn = 1;
        $projector = new Projector($this->log, $this->checkpoints);
        $journal = new Journal($this->log, new Clock(), observers: [new LiveProjections($projector, new Projections([$all, $games]))]);
        $activity = Activity::of('a', 'member:1', 'game.played', new DateTimeImmutable('2026-11-07 10:00:00 UTC'));

        try {
            $journal->record($activity);
            self::fail('The failure was swallowed.');
        } catch (RuntimeException) {
        }

        self::assertSame(0, $this->checkpoints->position('games'));
        $games->failOn = null;

        self::assertFalse($journal->record($activity)->new);
        self::assertSame([1], $games->applied);
        self::assertSame([1], $all->applied);
        self::assertSame(1, $this->checkpoints->position('games'));

        self::assertFalse($journal->record($activity)->new);
        self::assertSame([1], $games->applied);
    }

    public function testAnEntryToldAgainCatchesUpOnlyTheProjectionsThatReadIt(): void
    {
        $games = new Counter('games', Filter::all()->verbs('game.*'));
        $news = new Counter('news', Filter::all()->verbs('news.*'));
        $projector = new Projector($this->log, $this->checkpoints);
        $journal = new Journal($this->log, new Clock(), observers: [new LiveProjections($projector, new Projections([$games, $news]))]);
        $news->failOn = 1;

        try {
            $journal->record(Activity::of('n', 'member:1', 'news.read', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
            self::fail('The failure was swallowed.');
        } catch (RuntimeException) {
        }

        $news->failOn = null;
        $journal->record(Activity::of('a', 'member:1', 'game.played', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $journal->record(Activity::of('a', 'member:1', 'game.played', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));

        self::assertSame([], $news->applied);
        self::assertSame([2], $games->applied);
    }

    public function testAFailedLiveProjectionIsCaughtUpWhenTheSameCancellationIsGivenAgain(): void
    {
        $games = new Counter('games', Filter::all()->verbs('game.*'));
        $projector = new Projector($this->log, $this->checkpoints);
        $journal = new Journal($this->log, new Clock(), observers: [new LiveProjections($projector, new Projections([$games]))]);
        $journal->record(Activity::of('a', 'member:1', 'game.played', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $journal->record(Activity::of('b', 'member:1', 'news.read', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));

        $games->failOn = 3;

        try {
            $journal->cancel('a');
            self::fail('The failure was swallowed.');
        } catch (RuntimeException) {
        }

        $games->failOn = null;

        self::assertFalse($journal->cancel('a')?->new);
        self::assertSame([1, 3], $games->applied);
    }

    public function testAFailedLiveProjectionDoesNotHoldBackTheOthers(): void
    {
        $badges = new Counter('badges');
        $levels = new Counter('levels');
        $points = new Counter('points');
        $journal = new Journal($this->log, new Clock(), observers: [new LiveProjections(new Projector($this->log, $this->checkpoints), new Projections([$badges, $levels, $points]))]);
        $activity = Activity::of('a', 'member:1', 'game.played', new DateTimeImmutable('2026-11-07 10:00:00 UTC'));
        $badges->failOn = 1;
        $levels->failOn = 1;

        // The first failure is the one that comes through, once every projection was tried.
        foreach ([static fn (): mixed => $journal->record($activity), static fn (): mixed => $journal->record($activity)] as $run) {
            try {
                $run();
                self::fail('The failure was swallowed.');
            } catch (RuntimeException $exception) {
                self::assertSame('badges failed on 1.', $exception->getMessage());
            }

            self::assertSame([1], $points->applied);
        }

        $levels->failOn = null;
        $this->fails(static fn (): mixed => $journal->record($activity));
        self::assertSame([1], $levels->applied);

        $this->fails(static fn (): mixed => $journal->cancel('a'));
        self::assertSame([1, 2], $points->applied);
        $this->fails(static fn (): mixed => $journal->cancel('a'));
        self::assertSame([1, 2], $points->applied);
    }

    public function testAProjectionIsBehindAnEntryItHasNotSeen(): void
    {
        $projector = new Projector($this->log, $this->checkpoints);
        $this->checkpoints->save('games', 4);

        self::assertTrue($projector->behind(new Counter('games'), 5));
        self::assertFalse($projector->behind(new Counter('games'), 4));
        self::assertFalse($projector->behind(new Counter('games'), 3));
    }

    /**
     * @param Closure(): mixed $run
     */
    private function fails(Closure $run): void
    {
        try {
            $run();
        } catch (RuntimeException) {
            return;
        }

        self::fail('The failure was swallowed.');
    }

    private function append(string $key, string $member, string $verb, int $quantity = 1, string $at = '2026-11-07'): void
    {
        $this->log->append(Activity::of($key, $member, $verb, new DateTimeImmutable($at.' 00:00:00 UTC'), quantity: $quantity), new DateTimeImmutable());
    }
}
