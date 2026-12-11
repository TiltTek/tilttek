<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker\Tests\Unit;

use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\MinisTracker\Exception\InvalidMiniature;
use Tilttek\MinisTracker\Exception\MiniatureNotFound;
use Tilttek\MinisTracker\Exception\MinisConflict;
use Tilttek\MinisTracker\Exception\PhotoNotFound;
use Tilttek\MinisTracker\Internal\Guard;
use Tilttek\MinisTracker\Miniature;
use Tilttek\MinisTracker\Photo;
use Tilttek\MinisTracker\Progress;
use Tilttek\MinisTracker\Stage;
use Tilttek\MinisTracker\StageChange;

#[CoversClass(Stage::class)]
#[CoversClass(Progress::class)]
#[CoversClass(Miniature::class)]
#[CoversClass(Photo::class)]
#[CoversClass(StageChange::class)]
#[CoversClass(Guard::class)]
#[CoversClass(InvalidMiniature::class)]
#[CoversClass(MinisConflict::class)]
#[CoversClass(MiniatureNotFound::class)]
#[CoversClass(PhotoNotFound::class)]
final class ValuesTest extends TestCase
{
    private const string IDENTIFIER = ' is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.';

    private const string STAGES = 'unassembled, assembled, primed, painted, based';

    public function testTheStagesGoFromTheSprueToTheBase(): void
    {
        self::assertSame([0, 1, 2, 3, 4], array_map(static fn (Stage $stage): int => $stage->step(), Stage::cases()));
        self::assertSame([false, false, false, true, true], array_map(static fn (Stage $stage): bool => $stage->isPainted(), Stage::cases()));
        self::assertSame(Stage::Based, Stage::last());
    }

    public function testProgressCountsTheModelsAtEachStage(): void
    {
        $empty = new Progress();
        self::assertSame(['unassembled' => 0, 'assembled' => 0, 'primed' => 0, 'painted' => 0, 'based' => 0], $empty->counts);
        self::assertSame([0, 0, 0, 0], [$empty->total, $empty->painted(), $empty->percentPainted(), $empty->percentDone()]);

        $progress = new Progress(['based' => 1, 'unassembled' => 3, 'painted' => 2, 'primed' => 0]);
        self::assertSame(['unassembled' => 3, 'assembled' => 0, 'primed' => 0, 'painted' => 2, 'based' => 1], $progress->counts);
        self::assertSame([6, 3, 1, 2], [$progress->total, $progress->painted(), $progress->count(Stage::Based), $progress->count(Stage::Painted)]);
        self::assertSame(50, $progress->percentPainted());
        // (3 × 0 + 2 × 3 + 1 × 4) / (6 × 4) = 10 / 24, rounded down.
        self::assertSame(41, $progress->percentDone());
        self::assertSame(33, new Progress(['painted' => 1, 'assembled' => 2])->percentPainted());
        self::assertSame(99, new Progress(['based' => 99, 'primed' => 1])->percentPainted());
        self::assertSame(100, new Progress(['based' => 2])->percentDone());
        self::assertSame(100, new Progress(['painted' => 1, 'based' => 1])->percentPainted());
        self::assertSame(87, new Progress(['painted' => 1, 'based' => 1])->percentDone());
        self::assertSame(25, new Progress(['assembled' => 1])->percentDone());
        self::assertSame(50, new Progress(['primed' => 1])->percentDone());

        $this->invalid(static fn (): Progress => new Progress(['shelved' => 1]), '"shelved" is not a stage: '.self::STAGES.'.');
        $this->invalid(static fn (): Progress => new Progress(['primed' => -1]), 'The models at the stage "primed" are 0 or more.');
        self::assertSame(0, new Progress(['primed' => 0])->total);
    }

    public function testProgressAddsUpAndMoves(): void
    {
        $sum = new Progress(['unassembled' => 2, 'based' => 1])->plus(new Progress(['unassembled' => 1, 'primed' => 4]));
        self::assertSame(['unassembled' => 3, 'assembled' => 0, 'primed' => 4, 'painted' => 0, 'based' => 1], $sum->counts);
        self::assertSame(8, $sum->total);

        $moved = $sum->moved(Stage::Primed, Stage::Painted, 4);
        self::assertSame(['unassembled' => 3, 'assembled' => 0, 'primed' => 0, 'painted' => 4, 'based' => 1], $moved->counts);
        $back = $moved->moved(Stage::Painted, Stage::Primed, 4)->moved(Stage::Based, Stage::Unassembled, 1);
        self::assertSame(['unassembled' => 4, 'assembled' => 0, 'primed' => 4, 'painted' => 0, 'based' => 0], $back->counts);
        self::assertSame(8, $back->total);

        try {
            $sum->moved(Stage::Unassembled, Stage::Assembled, 4);
            self::fail('Four models moved from a stage that holds three.');
        } catch (MinisConflict $minisConflict) {
            self::assertSame('Only 3 models stand at the stage "unassembled".', $minisConflict->getMessage());
        }
    }

    public function testAMiniatureIsBoughtOnItsSprue(): void
    {
        $on = new DateTimeImmutable('2026-12-01');
        $miniature = new Miniature('box-1', 'ana', 'Skeleton warriors', 10, $on);

        self::assertSame(['box-1', 'ana', 'Skeleton warriors', 10, $on, null, null, [], false, 0], [$miniature->id, $miniature->owner, $miniature->name, $miniature->quantity, $miniature->acquiredOn, $miniature->source, $miniature->army, $miniature->recipes, $miniature->shared, $miniature->revision]);
        self::assertSame(10, $miniature->progress->count(Stage::Unassembled));
        self::assertTrue($miniature->isSeenBy('ana'));
        self::assertFalse($miniature->isSeenBy('bob'));

        $full = new Miniature('box-2', 'ana', str_repeat('n', 200), 1_000, $on, new Progress(['painted' => 1_000]), str_repeat('s', 200), 'army-1', ['r1', 'r2'], true, 7);
        self::assertSame([str_repeat('s', 200), 'army-1', ['r1', 'r2'], true, 7], [$full->source, $full->army, $full->recipes, $full->shared, $full->revision]);
        self::assertTrue($full->isSeenBy('bob'));
        self::assertCount(20, new Miniature('m', 'ana', 'n', 1, $on, recipes: array_map(static fn (int $i): string => 'r'.$i, range(1, 20)))->recipes);
    }

    public function testAMiniatureChangesOneThingAtATime(): void
    {
        $on = new DateTimeImmutable('2026-12-01');
        $miniature = new Miniature('box-1', 'ana', 'Knights', 3, $on, new Progress(['primed' => 3]), 'The shop', 'army-1', ['r1'], false, 2);

        self::assertEquals(new Miniature('box-1', 'ana', 'Knights', 3, $on, new Progress(['primed' => 3]), 'The shop', 'army-1', ['r1'], false, 3), $miniature->saved());
        self::assertEquals(new Miniature('box-1', 'ana', 'Knights', 3, $on, new Progress(['based' => 3]), 'The shop', 'army-1', ['r1'], false, 2), $miniature->withProgress(new Progress(['based' => 3])));
        self::assertEquals(new Miniature('box-1', 'ana', 'Knights', 3, $on, new Progress(['primed' => 3]), 'The shop', null, [], false, 2), $miniature->linkedTo(null, []));
        self::assertEquals(new Miniature('box-1', 'ana', 'Knights', 3, $on, new Progress(['primed' => 3]), 'The shop', 'army-2', ['r2', 'r3'], false, 2), $miniature->linkedTo('army-2', ['r2', 'r3']));
        self::assertEquals(new Miniature('box-1', 'ana', 'Knights', 3, $on, new Progress(['primed' => 3]), 'The shop', 'army-1', ['r1'], true, 2), $miniature->sharedAs(true));
        self::assertEquals($miniature, $miniature->sharedAs(true)->sharedAs(false));
        self::assertTrue($miniature->sharedAs(true)->saved()->shared);
        self::assertSame(3, $miniature->withProgress(new Progress(['based' => 3]))->saved()->progress->count(Stage::Based));
    }

    public function testAMiniatureRefusesWhatDoesNotHoldTogether(): void
    {
        $on = new DateTimeImmutable('2026-12-01');

        $this->invalid(static fn (): Miniature => new Miniature('1', 'ana', 'n', 1, $on), 'The identifier of a miniature'.self::IDENTIFIER);
        $this->invalid(static fn (): Miniature => new Miniature('m', 'a@b', 'n', 1, $on), 'The identifier of an owner'.self::IDENTIFIER);
        $this->invalid(static fn (): Miniature => new Miniature('m', 'ana', str_repeat('n', 201), 1, $on), 'The name of a miniature is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->invalid(static fn (): Miniature => new Miniature('m', 'ana', ' ', 1, $on), 'The name of a miniature is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->invalid(static fn (): Miniature => new Miniature('m', 'ana', "a\tb", 1, $on), 'The name of a miniature is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->invalid(static fn (): Miniature => new Miniature('m', 'ana', "\xff", 1, $on), 'The name of a miniature is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->invalid(static fn (): Miniature => new Miniature('m', 'ana', 'n', 0, $on), 'The models of a miniature is between 1 and 1000.');
        $this->invalid(static fn (): Miniature => new Miniature('m', 'ana', 'n', 1_001, $on), 'The models of a miniature is between 1 and 1000.');
        $this->invalid(static fn (): Miniature => new Miniature('m', 'ana', 'n', 1, $on, source: str_repeat('s', 201)), 'Where a miniature comes from is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->invalid(static fn (): Miniature => new Miniature('m', 'ana', 'n', 1, $on, army: ''), 'The identifier of an army'.self::IDENTIFIER);
        $this->invalid(static fn (): Miniature => new Miniature('m', 'ana', 'n', 1, $on, recipes: array_map(static fn (int $i): string => 'r'.$i, range(1, 21))), 'The recipes of a miniature is between 0 and 20.');
        $this->invalid(static fn (): Miniature => new Miniature('m', 'ana', 'n', 1, $on, recipes: ['r 1']), 'The identifier of a recipe'.self::IDENTIFIER);
        $this->invalid(static fn (): Miniature => new Miniature('m', 'ana', 'n', 1, $on, recipes: ['r1', 'r2', 'r1']), 'The recipes of a miniature name each one once.');
        $this->invalid(static fn (): Miniature => new Miniature('m', 'ana', 'n', 1, $on, revision: -1), 'The revision of a miniature is between 0 and '.\PHP_INT_MAX.'.');
        $this->invalid(static fn (): Miniature => new Miniature('m', 'ana', 'n', 3, $on, new Progress(['primed' => 2])), 'The models at each stage add up to 2, the models of the miniature are 3.');
        $this->invalid(static fn (): Miniature => new Miniature('m', 'ana', 'n', 3, $on, new Progress(['primed' => 4])), 'The models at each stage add up to 4, the models of the miniature are 3.');
        $this->invalid(static fn (): Miniature => new Miniature('m', 'ana', 'n', 1, $on)->linkedTo('army-1', ['r1', 'r1']), 'The recipes of a miniature name each one once.');
    }

    public function testAPhotoSaysWhoseWorkItShows(): void
    {
        $on = new DateTimeImmutable('2026-12-02');
        $photo = new Photo('p1', 'box-1', Stage::Primed, str_repeat('l', 2_048), str_repeat('c', 200), $on);

        self::assertSame(['p1', 'box-1', Stage::Primed, $on], [$photo->id, $photo->miniature, $photo->stage, $photo->takenOn]);
        $this->invalid(static fn (): Photo => new Photo('', 'box-1', Stage::Primed, 'l', 'c', $on), 'The identifier of a photo'.self::IDENTIFIER);
        $this->invalid(static fn (): Photo => new Photo('p1', '', Stage::Primed, 'l', 'c', $on), 'The identifier of a miniature'.self::IDENTIFIER);
        $this->invalid(static fn (): Photo => new Photo('p1', 'box-1', Stage::Primed, str_repeat('l', 2_049), 'c', $on), 'The location of a photo is UTF-8 text without control characters, 2048 bytes at most, not blank.');
        $this->invalid(static fn (): Photo => new Photo('p1', 'box-1', Stage::Primed, 'l', '', $on), 'The credit of a photo is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->invalid(static fn (): Photo => new Photo('p1', 'box-1', Stage::Primed, 'l', str_repeat('c', 201), $on), 'The credit of a photo is UTF-8 text without control characters, 200 bytes at most, not blank.');
    }

    public function testAChangeCountsTheModelsReachingAStage(): void
    {
        $on = new DateTimeImmutable('2026-12-03');
        $forward = new StageChange('box-1', 'ana', Stage::Primed, Stage::Based, 4, $on);

        self::assertSame(['box-1', 'ana', Stage::Primed, Stage::Based, 4, $on], [$forward->miniature, $forward->owner, $forward->from, $forward->to, $forward->models, $forward->on]);
        self::assertSame([0, 0, 0, 4, 4], array_map($forward->reaching(...), Stage::cases()));
        self::assertSame([0, 0, -4, -4, -4], array_map(new StageChange('box-1', 'ana', Stage::Based, Stage::Assembled, 4, $on)->reaching(...), Stage::cases()));
        self::assertSame(1_000, new StageChange('box-1', 'ana', Stage::Unassembled, Stage::Assembled, 1_000, $on)->reaching(Stage::Assembled));

        $this->invalid(static fn (): StageChange => new StageChange('', 'ana', Stage::Primed, Stage::Based, 1, $on), 'The identifier of a miniature'.self::IDENTIFIER);
        $this->invalid(static fn (): StageChange => new StageChange('m', '', Stage::Primed, Stage::Based, 1, $on), 'The identifier of an owner'.self::IDENTIFIER);
        $this->invalid(static fn (): StageChange => new StageChange('m', 'ana', Stage::Primed, Stage::Based, 0, $on), 'The models moved is between 1 and 1000.');
        $this->invalid(static fn (): StageChange => new StageChange('m', 'ana', Stage::Primed, Stage::Based, 1_001, $on), 'The models moved is between 1 and 1000.');
        $this->invalid(static fn (): StageChange => new StageChange('m', 'ana', Stage::Primed, Stage::Primed, 1, $on), 'Models moved leave their stage: "primed" to "primed".');
    }

    public function testTheIdentifiersAndTheTextsKeepTheirShape(): void
    {
        self::assertSame('a', Guard::identifier('a', 'x'));
        self::assertSame($long = 'a'.str_repeat('b', 127), Guard::identifier($long, 'x'));
        self::assertSame('a1_.:-Z', Guard::identifier('a1_.:-Z', 'x'));
        self::assertSame('Ünïcode ✓', Guard::text('Ünïcode ✓', 13, 'x'));
        self::assertSame(5, Guard::range(5, 5, 5, 'x'));

        $this->invalid(static fn (): string => Guard::identifier('a'.str_repeat('b', 128), 'x'), 'The identifier of x'.self::IDENTIFIER);
        $this->invalid(static fn (): string => Guard::identifier("a\n", 'x'), 'The identifier of x'.self::IDENTIFIER);
        $this->invalid(static fn (): string => Guard::identifier(' a', 'x'), 'The identifier of x'.self::IDENTIFIER);
        $this->invalid(static fn (): string => Guard::text("a\n", 10, 'X'), 'X is UTF-8 text without control characters, 10 bytes at most, not blank.');
        $this->invalid(static fn (): string => Guard::text("\na", 10, 'X'), 'X is UTF-8 text without control characters, 10 bytes at most, not blank.');
        $this->invalid(static fn (): int => Guard::range(4, 5, 6, 'X'), 'X is between 5 and 6.');
        $this->invalid(static fn (): int => Guard::range(7, 5, 6, 'X'), 'X is between 5 and 6.');
    }

    public function testTheNotFoundExceptionsNameTheIdentifier(): void
    {
        self::assertSame('No miniature "box-1".', MiniatureNotFound::withId('box-1')->getMessage());
        self::assertSame('No photo "p1".', PhotoNotFound::withId('p1')->getMessage());
    }

    /**
     * @param Closure(): mixed $build
     */
    private function invalid(Closure $build, string $message): void
    {
        try {
            $build();
        } catch (Throwable $throwable) {
            self::assertInstanceOf(InvalidMiniature::class, $throwable);
            self::assertSame($message, $throwable->getMessage());

            return;
        }

        self::fail('Expected: '.$message);
    }
}
