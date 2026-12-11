<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker\Tests\Unit;

use Closure;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\MinisTracker\Exception\InvalidMiniature;
use Tilttek\MinisTracker\Exception\MiniatureNotFound;
use Tilttek\MinisTracker\Exception\MinisConflict;
use Tilttek\MinisTracker\Exception\NotAllowed;
use Tilttek\MinisTracker\Exception\PhotoNotFound;
use Tilttek\MinisTracker\Miniature;
use Tilttek\MinisTracker\MinisTracker;
use Tilttek\MinisTracker\Photo;
use Tilttek\MinisTracker\Progress;
use Tilttek\MinisTracker\Stage;
use Tilttek\MinisTracker\StageChange;
use Tilttek\MinisTracker\Store\InMemoryMinisStore;

#[CoversClass(MinisTracker::class)]
#[CoversClass(InMemoryMinisStore::class)]
#[CoversClass(NotAllowed::class)]
final class MinisTrackerTest extends TestCase
{
    private InMemoryMinisStore $store;

    private MinisTracker $tracker;

    private DateTimeImmutable $bought;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryMinisStore();
        $this->tracker = new MinisTracker($this->store);
        $this->bought = new DateTimeImmutable('2026-11-20');
    }

    public function testAMiniatureIsAddedOnceAndKept(): void
    {
        $added = $this->tracker->add(new Miniature('box-1', 'ana', 'Skeletons', 10, $this->bought));

        self::assertSame(1, $added->revision);
        self::assertSame($added, $this->store->miniature('box-1'));
        self::assertSame($added, $this->tracker->miniature('box-1', 'ana'));

        $this->fails(fn (): Miniature => $this->tracker->add(new Miniature('box-1', 'bob', 'Other', 1, $this->bought)), MinisConflict::class, 'A miniature "box-1" already exists.');
        $this->fails(fn (): Miniature => $this->tracker->add(new Miniature('box-2', 'ana', 'Other', 1, $this->bought, revision: 1)), InvalidMiniature::class, 'A miniature is added new, never saved before.');
        $this->fails(fn (): Miniature => $this->tracker->miniature('box-9', 'ana'), MiniatureNotFound::class, 'No miniature "box-9".');
    }

    public function testACollectionHoldsTenThousandMiniatures(): void
    {
        for ($i = 1; $i < MinisTracker::MAX_MINIATURES; ++$i) {
            $this->store->saveMiniature(new Miniature('m'.$i, 'ana', 'n', 1, $this->bought, revision: 1));
        }

        $this->store->saveMiniature(new Miniature('other', 'bob', 'n', 1, $this->bought, revision: 1));
        self::assertSame(1, $this->tracker->add(new Miniature('last', 'ana', 'n', 1, $this->bought))->revision);
        $this->fails(fn (): Miniature => $this->tracker->add(new Miniature('more', 'ana', 'n', 1, $this->bought)), InvalidMiniature::class, 'A collection holds 10000 miniatures at most.');
        self::assertSame(1, $this->tracker->add(new Miniature('more', 'bob', 'n', 1, $this->bought))->revision);
    }

    public function testACollectionShowsToOthersOnlyWhatIsShared(): void
    {
        $this->tracker->add(new Miniature('box-1', 'ana', 'Skeletons', 10, $this->bought));
        $this->tracker->add(new Miniature('box-2', 'ana', 'Knights', 5, $this->bought, new Progress(['painted' => 5])));
        $this->tracker->add(new Miniature('box-3', 'bob', 'Goblins', 7, $this->bought));

        self::assertSame(['box-1', 'box-2'], $this->ids($this->tracker->collection('ana', 'ana')));
        self::assertSame([], $this->tracker->collection('ana', 'bob'));
        $this->fails(fn (): Miniature => $this->tracker->miniature('box-1', 'bob'), MiniatureNotFound::class, 'No miniature "box-1".');

        $shared = $this->tracker->share('box-2', true, 'ana');
        self::assertTrue($shared->shared);
        self::assertSame(2, $shared->revision);
        self::assertSame(['box-2'], $this->ids($this->tracker->collection('ana', 'bob')));
        self::assertSame($shared, $this->tracker->miniature('box-2', 'bob'));
        self::assertSame(['box-3'], $this->ids($this->tracker->collection('bob', 'bob')));
        self::assertSame([$this->store->miniature('box-3')], $this->store->miniatures('bob'));

        self::assertSame(['unassembled' => 10, 'assembled' => 0, 'primed' => 0, 'painted' => 5, 'based' => 0], $this->tracker->progress('ana', 'ana')->counts);
        self::assertSame(['unassembled' => 0, 'assembled' => 0, 'primed' => 0, 'painted' => 5, 'based' => 0], $this->tracker->progress('ana', 'bob')->counts);
        self::assertSame(0, $this->tracker->progress('carl', 'carl')->total);

        self::assertFalse($this->tracker->share('box-2', false, 'ana')->shared);
        self::assertSame([], $this->tracker->collection('ana', 'bob'));
    }

    public function testOnlyTheOwnerChangesAMiniature(): void
    {
        $this->tracker->add(new Miniature('box-1', 'ana', 'Skeletons', 10, $this->bought, shared: true));
        $on = new DateTimeImmutable('2026-12-01');

        $this->fails(fn (): Miniature => $this->tracker->move('box-1', Stage::Unassembled, Stage::Assembled, 1, $on, 'bob'), NotAllowed::class, 'Only the owner changes a miniature.');
        $this->fails(fn (): Miniature => $this->tracker->link('box-1', 'army', [], 'bob'), NotAllowed::class, 'Only the owner changes a miniature.');
        $this->fails(fn (): Miniature => $this->tracker->share('box-1', false, 'bob'), NotAllowed::class, 'Only the owner changes a miniature.');
        $this->fails(fn (): null => $this->tracker->remove('box-1', 'bob'), NotAllowed::class, 'Only the owner changes a miniature.');
        $this->fails(fn (): Photo => $this->tracker->addPhoto(new Photo('p1', 'box-1', Stage::Primed, 'l', 'c', $on), 'bob'), NotAllowed::class, 'Only the owner changes a miniature.');
        $this->fails(fn (): Miniature => $this->tracker->move('box-9', Stage::Unassembled, Stage::Assembled, 1, $on, 'ana'), MiniatureNotFound::class, 'No miniature "box-9".');

        self::assertSame(1, $this->store->miniature('box-1')?->revision);
        self::assertSame([], $this->store->changes('ana'));
    }

    public function testModelsMoveFromStageToStageAndTheHistoryKeepsTheWay(): void
    {
        $this->tracker->add(new Miniature('box-1', 'ana', 'Skeletons', 10, $this->bought));
        $this->tracker->add(new Miniature('box-2', 'bob', 'Goblins', 3, $this->bought));

        $first = new DateTimeImmutable('2026-12-01');
        $second = new DateTimeImmutable('2026-12-15');
        $third = new DateTimeImmutable('2027-01-02');

        $this->tracker->move('box-1', Stage::Unassembled, Stage::Primed, 6, $first, 'ana');
        $this->tracker->move('box-1', Stage::Primed, Stage::Painted, 4, $second, 'ana');
        $this->tracker->move('box-2', Stage::Unassembled, Stage::Painted, 3, $second, 'bob');

        $moved = $this->tracker->move('box-1', Stage::Painted, Stage::Primed, 1, $third, 'ana');

        self::assertSame(4, $moved->revision);
        self::assertSame(['unassembled' => 4, 'assembled' => 0, 'primed' => 3, 'painted' => 3, 'based' => 0], $moved->progress->counts);
        self::assertSame($moved, $this->store->miniature('box-1'));

        $december = [new DateTimeImmutable('2026-12-01'), new DateTimeImmutable('2027-01-01')];
        self::assertEquals([
            new StageChange('box-1', 'ana', Stage::Unassembled, Stage::Primed, 6, $first),
            new StageChange('box-1', 'ana', Stage::Primed, Stage::Painted, 4, $second),
        ], $this->tracker->history('ana', $december[0], $december[1], 'ana'));
        self::assertCount(3, $this->tracker->history('ana', $first, new DateTimeImmutable('2027-01-02 00:00:01'), 'ana'));
        self::assertCount(2, $this->tracker->history('ana', $first, $third, 'ana'));
        self::assertCount(2, $this->tracker->history('ana', $second, new DateTimeImmutable('2028-01-01'), 'ana'));
        self::assertEquals([new StageChange('box-1', 'ana', Stage::Painted, Stage::Primed, 1, $third)], $this->tracker->history('ana', new DateTimeImmutable('2026-12-15 00:00:01'), new DateTimeImmutable('2028-01-01'), 'ana'));
        self::assertEquals([new StageChange('box-2', 'bob', Stage::Unassembled, Stage::Painted, 3, $second)], $this->store->changes('bob'));

        self::assertSame(4, $this->tracker->reached('ana', Stage::Painted, $december[0], $december[1], 'ana'));
        self::assertSame(6, $this->tracker->reached('ana', Stage::Primed, $december[0], $december[1], 'ana'));
        self::assertSame(3, $this->tracker->reached('ana', Stage::Painted, $first, new DateTimeImmutable('2028-01-01'), 'ana'));
        self::assertSame(-1, $this->tracker->reached('ana', Stage::Painted, $third, new DateTimeImmutable('2028-01-01'), 'ana'));
        self::assertSame(0, $this->tracker->reached('ana', Stage::Based, $first, new DateTimeImmutable('2028-01-01'), 'ana'));
        self::assertSame(3, $this->tracker->reached('bob', Stage::Painted, $first, $third, 'bob'));

        $this->fails(fn (): array => $this->tracker->history('ana', $first, $third, 'bob'), NotAllowed::class, 'The history of a collection is read by its owner only.');
        $this->fails(fn (): int => $this->tracker->reached('ana', Stage::Painted, $first, $third, 'bob'), NotAllowed::class, 'The history of a collection is read by its owner only.');
    }

    public function testAMoveThatDoesNotHoldIsNotKept(): void
    {
        $this->tracker->add(new Miniature('box-1', 'ana', 'Skeletons', 2, $this->bought));
        $on = new DateTimeImmutable('2026-12-01');

        $this->fails(fn (): Miniature => $this->tracker->move('box-1', Stage::Unassembled, Stage::Primed, 3, $on, 'ana'), MinisConflict::class, 'Only 2 models stand at the stage "unassembled".');
        $this->fails(fn (): Miniature => $this->tracker->move('box-1', Stage::Unassembled, Stage::Primed, 0, $on, 'ana'), InvalidMiniature::class, 'The models moved is between 1 and 1000.');
        $this->fails(fn (): Miniature => $this->tracker->move('box-1', Stage::Unassembled, Stage::Unassembled, 1, $on, 'ana'), InvalidMiniature::class, 'Models moved leave their stage: "unassembled" to "unassembled".');

        $stale = $this->store->miniature('box-1');
        $this->tracker->move('box-1', Stage::Unassembled, Stage::Primed, 1, $on, 'ana');
        self::assertNotNull($stale);
        $this->fails(fn (): null => $this->store->saveMiniature($stale->saved()), MinisConflict::class, 'The miniature "box-1" has changed since it was read: reload it and try again.');
        self::assertCount(1, $this->store->changes('ana'));
    }

    public function testAMiniatureLinksToItsArmyAndItsRecipes(): void
    {
        $this->tracker->add(new Miniature('box-1', 'ana', 'Skeletons', 2, $this->bought));

        $linked = $this->tracker->link('box-1', 'undead-army', ['bone', 'rust'], 'ana');
        self::assertSame(['undead-army', ['bone', 'rust'], 2], [$linked->army, $linked->recipes, $linked->revision]);
        self::assertSame($linked, $this->store->miniature('box-1'));

        $unlinked = $this->tracker->link('box-1', null, [], 'ana');
        self::assertSame([null, []], [$unlinked->army, $unlinked->recipes]);
    }

    public function testPhotosFollowTheirMiniature(): void
    {
        $this->tracker->add(new Miniature('box-1', 'ana', 'Skeletons', 2, $this->bought));
        $this->tracker->add(new Miniature('box-2', 'ana', 'Knights', 2, $this->bought));

        $on = new DateTimeImmutable('2026-12-01');
        $primed = new Photo('p1', 'box-1', Stage::Primed, 'photos/p1.jpg', 'Ana', $on);
        $painted = new Photo('p2', 'box-1', Stage::Painted, 'photos/p2.jpg', 'Ana', $on);

        self::assertSame($primed, $this->tracker->addPhoto($primed, 'ana'));
        $this->tracker->addPhoto($painted, 'ana');
        $this->tracker->addPhoto(new Photo('p3', 'box-2', Stage::Primed, 'photos/p3.jpg', 'Ana', $on), 'ana');
        self::assertSame([$primed, $painted], $this->tracker->photos('box-1', 'ana'));

        $this->fails(fn (): Photo => $this->tracker->addPhoto(new Photo('p1', 'box-2', Stage::Primed, 'l', 'c', $on), 'ana'), MinisConflict::class, 'A photo "p1" already exists.');
        $this->fails(fn (): array => $this->tracker->photos('box-1', 'bob'), MiniatureNotFound::class, 'No miniature "box-1".');
        $this->fails(fn (): null => $this->tracker->removePhoto('p1', 'bob'), PhotoNotFound::class, 'No photo "p1".');
        $this->fails(fn (): null => $this->tracker->removePhoto('p9', 'ana'), PhotoNotFound::class, 'No photo "p9".');

        $this->tracker->share('box-1', true, 'ana');
        self::assertSame([$primed, $painted], $this->tracker->photos('box-1', 'bob'));
        $this->fails(fn (): null => $this->tracker->removePhoto('p1', 'bob'), NotAllowed::class, 'Only the owner changes a miniature.');

        $this->tracker->removePhoto('p1', 'ana');
        self::assertSame([$painted], $this->tracker->photos('box-1', 'ana'));
        self::assertNull($this->store->photo('p1'));
    }

    public function testAMiniatureHasFiftyPhotos(): void
    {
        $this->tracker->add(new Miniature('box-1', 'ana', 'Skeletons', 2, $this->bought));
        $this->tracker->add(new Miniature('box-2', 'ana', 'Knights', 2, $this->bought));

        $on = new DateTimeImmutable('2026-12-01');

        for ($i = 1; $i <= MinisTracker::MAX_PHOTOS; ++$i) {
            $this->tracker->addPhoto(new Photo('p'.$i, 'box-1', Stage::Primed, 'l', 'c', $on), 'ana');
        }

        $this->fails(fn (): Photo => $this->tracker->addPhoto(new Photo('more', 'box-1', Stage::Primed, 'l', 'c', $on), 'ana'), InvalidMiniature::class, 'A miniature has 50 photos at most.');
        self::assertSame('other', $this->tracker->addPhoto(new Photo('other', 'box-2', Stage::Primed, 'l', 'c', $on), 'ana')->id);
    }

    public function testARemovedMiniatureTakesItsPhotosAndItsHistory(): void
    {
        $this->tracker->add(new Miniature('box-1', 'ana', 'Skeletons', 2, $this->bought));
        $this->tracker->add(new Miniature('box-2', 'ana', 'Knights', 2, $this->bought));

        $on = new DateTimeImmutable('2026-12-01');
        $this->tracker->move('box-1', Stage::Unassembled, Stage::Primed, 2, $on, 'ana');
        $this->tracker->move('box-2', Stage::Unassembled, Stage::Primed, 1, $on, 'ana');
        $this->tracker->addPhoto(new Photo('p1', 'box-1', Stage::Primed, 'l', 'c', $on), 'ana');

        $kept = $this->tracker->addPhoto(new Photo('p2', 'box-2', Stage::Primed, 'l', 'c', $on), 'ana');

        $this->tracker->remove('box-1', 'ana');

        self::assertNull($this->store->miniature('box-1'));
        self::assertNull($this->store->photo('p1'));
        self::assertSame([$kept], $this->store->photos('box-2'));
        self::assertEquals([new StageChange('box-2', 'ana', Stage::Unassembled, Stage::Primed, 1, $on)], $this->store->changes('ana'));
        self::assertSame(['box-2'], $this->ids($this->tracker->collection('ana', 'ana')));
        self::assertSame(1, $this->store->miniature('box-2')?->progress->count(Stage::Primed));
    }

    /**
     * @param list<Miniature> $miniatures
     *
     * @return list<string>
     */
    private function ids(array $miniatures): array
    {
        return array_map(static fn (Miniature $miniature): string => $miniature->id, $miniatures);
    }

    /**
     * @param Closure(): mixed        $act
     * @param class-string<Throwable> $class
     */
    private function fails(Closure $act, string $class, string $message): void
    {
        try {
            $act();
        } catch (Throwable $throwable) {
            self::assertInstanceOf($class, $throwable);
            self::assertSame($message, $throwable->getMessage());

            return;
        }

        self::fail('Expected: '.$message);
    }
}
