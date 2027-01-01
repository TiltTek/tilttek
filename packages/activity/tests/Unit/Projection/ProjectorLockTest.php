<?php

declare(strict_types=1);

namespace Tilttek\Activity\Tests\Unit\Projection;

use Closure;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Contract\ProjectionLock;
use Tilttek\Activity\Entry;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\Activity\Projection\InMemoryCheckpoints;
use Tilttek\Activity\Projection\NoProjectionLock;
use Tilttek\Activity\Projection\Projector;
use Tilttek\Activity\Tests\Unit\Fixture\Counter;
use Tilttek\Activity\Tests\Unit\Fixture\HeldLock;
use Tilttek\Activity\Tests\Unit\Fixture\ReplayWitness;

#[CoversClass(Projector::class)]
#[CoversClass(NoProjectionLock::class)]
final class ProjectorLockTest extends TestCase
{
    private InMemoryActivityLog $log;

    private InMemoryCheckpoints $checkpoints;

    #[Override]
    protected function setUp(): void
    {
        $this->log = new InMemoryActivityLog();
        $this->checkpoints = new InMemoryCheckpoints();
    }

    public function testACatchUpAppliesNothingWhileAnotherRuns(): void
    {
        $this->append('a');
        $lock = new HeldLock();
        $lock->held = ['counter' => true];

        $counter = new Counter();
        $projector = $this->projector($lock);

        self::assertSame(0, $projector->catchUp($counter));
        self::assertSame([], $counter->applied);
        self::assertSame(0, $this->checkpoints->position('counter'));

        // The lock of another projection keeps nobody out.
        $other = new Counter('other');
        self::assertSame(1, $projector->catchUp($other));
        self::assertSame([1], $other->applied);
    }

    public function testACatchUpAskedFromWithinAnotherDoesNotApplyTwice(): void
    {
        $this->append('a');
        $this->append('b');
        $projector = $this->projector(new HeldLock());
        $witness = new ReplayWitness();
        $witness->during = static function () use ($projector, $witness): void {
            self::assertSame(0, $projector->catchUp($witness));
        };

        self::assertSame(2, $projector->catchUp($witness));
        self::assertSame([1, 2], $witness->seen);
    }

    public function testTheRunThatHeldTheLockTakesUpWhatWasWrittenMeanwhile(): void
    {
        $this->append('a');
        $counter = new Counter();
        $lock = new HeldLock();
        $projector = $this->projector($lock);
        $lock->beforeRelease = function () use ($projector, $counter): void {
            $this->append('b');
            self::assertSame(0, $projector->catchUp($counter), 'This one is turned away.');
        };

        self::assertSame(2, $projector->catchUp($counter));
        self::assertSame([1, 2], $counter->applied);

        $lock->beforeRelease = function () use ($projector, $counter): void {
            $this->append('c');
            self::assertSame(0, $projector->catchUp($counter));
        };
        $counter->applied = [];

        self::assertSame(3, $projector->rebuild($counter));
        self::assertSame([1, 2, 3], $counter->applied);
    }

    public function testARebuildWaitsForTheRunThatHoldsTheLock(): void
    {
        $this->append('a');
        $lock = new HeldLock();
        $lock->held = ['counter' => true];

        $counter = new Counter();

        self::assertSame(1, $this->projector($lock)->rebuild($counter));
        self::assertSame([1], $counter->applied);
        self::assertSame('wait', $lock->told[0]);
    }

    public function testARebuildThatNeverGetsTheLockAppliesNothing(): void
    {
        $this->append('a');
        $lock = self::createStub(ProjectionLock::class);
        $lock->method('hold')->willReturn(null);
        $counter = new Counter();

        self::assertSame(0, new Projector($this->log, $this->checkpoints, lock: $lock)->rebuild($counter));
        self::assertSame([], $counter->resets);
    }

    public function testTheLockIsKeptAfterEachBatchAndTheReset(): void
    {
        foreach (['a', 'b', 'c'] as $key) {
            $this->append($key);
        }

        $lock = new HeldLock();
        $counter = new Counter();
        new Projector($this->log, $this->checkpoints, 2, lock: $lock)->catchUp($counter);
        self::assertSame(['try', 'refresh', 'refresh', 'release'], $lock->told);

        $lock = new HeldLock();
        new Projector($this->log, $this->checkpoints, 2, lock: $lock)->rebuild($counter);
        self::assertSame(['wait', 'refresh', 'refresh', 'refresh', 'refresh', 'release'], \array_slice($lock->told, 0, 6));
    }

    public function testAFailureReleasesTheLock(): void
    {
        $this->append('a');
        $lock = new HeldLock();
        $counter = new Counter();
        $counter->failOn = 1;

        try {
            $this->projector($lock)->catchUp($counter);
            self::fail('The failure was swallowed.');
        } catch (RuntimeException) {
        }

        self::assertSame([], $lock->held);
    }

    public function testWithoutALockTheWorkRuns(): void
    {
        $refreshed = null;

        self::assertSame(3, new NoProjectionLock()->hold('counter', false, static function (Closure $refresh) use (&$refreshed): int {
            $refresh();
            $refreshed = true;

            return 3;
        }));
        self::assertTrue($refreshed);
    }

    private function projector(HeldLock $lock): Projector
    {
        return new Projector($this->log, $this->checkpoints, lock: $lock);
    }

    private function append(string $key): Entry
    {
        return $this->log->append(Activity::of($key, 'member:1', 'game.played', new DateTimeImmutable('2026-11-07 00:00:00 UTC')), new DateTimeImmutable())->entry;
    }
}
