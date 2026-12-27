<?php

declare(strict_types=1);

namespace Tilttek\SessionPrep\Tests\Unit;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\SessionPrep\Exception\InvalidPreparation;
use Tilttek\SessionPrep\NonPlayerCharacter;
use Tilttek\SessionPrep\Place;
use Tilttek\SessionPrep\Preparation;
use Tilttek\SessionPrep\Scene;
use Tilttek\SessionPrep\SceneStatus;
use Tilttek\SessionPrep\SessionPreparer;
use Tilttek\SessionPrep\Store\InMemoryPreparationStore;
use Tilttek\SessionPrep\Timing;

#[CoversClass(Timing::class)]
#[CoversClass(Scene::class)]
#[CoversClass(Preparation::class)]
#[CoversClass(SessionPreparer::class)]
final class TimingTest extends TestCase
{
    /**
     * @param list<Scene> $scenes
     */
    private static function preparation(array $scenes = [], ?int $minutes = null, string $id = 'prep-1'): Preparation
    {
        return new Preparation($id, 'campaign-1', 'member-1', 'The docks', scenes: $scenes, minutes: $minutes);
    }

    public function testAnOverlongPreparationTellsWhatToCut(): void
    {
        $timing = self::preparation([
            new Scene('opening', 'Opening', minutes: 30),
            new Scene('market', 'The market', minutes: 45, optional: true),
            new Scene('docks', 'The docks', minutes: 90),
            new Scene('chase', 'A chase', minutes: 40, optional: true),
            new Scene('finale', 'Finale', minutes: 60),
        ], 240)->timing();

        self::assertSame([180, 85, 265, 240], [$timing->kept, $timing->optional, $timing->total(), $timing->available]);
        self::assertSame([25, 0], [$timing->over(), $timing->overWithoutOptional()]);
        self::assertSame(['market', 'chase'], $timing->cuttable);
        self::assertSame([], $timing->untimed);
    }

    public function testAPreparationThatFitsExactlyIsNotOver(): void
    {
        $scenes = [new Scene('opening', 'Opening', minutes: 60)];

        self::assertSame(0, self::preparation($scenes, 60)->timing()->over());
        self::assertSame(1, self::preparation($scenes, 59)->timing()->over());
        self::assertSame(1, self::preparation($scenes, 59)->timing()->overWithoutOptional());
        self::assertSame(0, self::preparation($scenes, 90)->timing()->over());
    }

    public function testWithoutTheTimeOfTheSessionNothingIsCompared(): void
    {
        $timing = self::preparation([new Scene('opening', 'Opening', minutes: 60)])->timing();

        self::assertSame(60, $timing->total());
        self::assertNull($timing->available);
        self::assertNull($timing->over());
        self::assertNull($timing->overWithoutOptional());
    }

    public function testScenesWithoutATimeAreNamedAndSkippedOnesLeftOut(): void
    {
        $timing = self::preparation([
            new Scene('cut', 'Cut', status: SceneStatus::Skipped),
            new Scene('cut-too', 'Cut too', status: SceneStatus::Skipped, minutes: 500, optional: true),
            new Scene('opening', 'Opening'),
            new Scene('market', 'The market', optional: true),
            new Scene('played', 'Played', status: SceneStatus::Played, minutes: 20, optional: true),
        ], 60)->timing();

        self::assertSame(['opening', 'market'], $timing->untimed);
        self::assertSame(['market'], $timing->cuttable);
        self::assertSame([20, 0], [$timing->kept, $timing->optional]);
    }

    public function testASceneKeepsItsTimeThroughEachChange(): void
    {
        $scene = new Scene('docks', 'Docks', '', ['mara'], ['pier'], minutes: 45, optional: true);

        foreach ([$scene->withStatus(SceneStatus::Played), $scene->withoutCharacter('mara'), $scene->withoutPlace('pier')] as $changed) {
            self::assertSame([45, true], [$changed->minutes, $changed->optional]);
        }

        self::assertSame([null, false], [new Scene('s', 'S')->minutes, new Scene('s', 'S')->optional]);
    }

    public function testAPreparationKeepsTheTimeOfItsSession(): void
    {
        $preparation = self::preparation()->withMinutes(180);

        self::assertSame(180, $preparation->minutes);
        self::assertSame(180, $preparation->withTitle('Other')->minutes);
        self::assertNull($preparation->withMinutes(null)->minutes);
    }

    public function testCarriedOverScenesKeepTheirTimeAndTheSessionItsOwn(): void
    {
        $preparer = new SessionPreparer(new InMemoryPreparationStore());
        $preparer->create(new Preparation('prep-1', 'campaign-1', 'member-1', 'One', scenes: [new Scene('docks', 'Docks', '', ['mara'], ['pier'], minutes: 45, optional: true)], characters: [new NonPlayerCharacter('mara', 'Mara')], places: [new Place('pier', 'Pier')], minutes: 120));
        $preparer->create(self::preparation(minutes: 200, id: 'prep-2'));

        $carried = $preparer->carryOver('prep-1', 'prep-2', 'member-1');

        self::assertSame(200, $carried->minutes);
        self::assertSame([45, true], [$carried->scene('docks')?->minutes, $carried->scene('docks')?->optional]);
    }

    /**
     * @param Closure(): mixed $build
     */
    #[DataProvider('badTimes')]
    public function testATimeIsBounded(Closure $build, string $message): void
    {
        $this->expectException(InvalidPreparation::class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function badTimes(): iterable
    {
        yield 'scene without a minute' => [static fn (): Scene => new Scene('s', 'S', minutes: 0), 'A scene lasts 1 to 1440 minutes.'];
        yield 'scene too long' => [static fn (): Scene => new Scene('s', 'S', minutes: 1441), 'A scene lasts 1 to 1440 minutes.'];
        yield 'session without a minute' => [static fn (): Preparation => self::preparation(minutes: 0), 'A session lasts 1 to 1440 minutes.'];
        yield 'session too long' => [static fn (): Preparation => self::preparation(minutes: 1441), 'A session lasts 1 to 1440 minutes.'];
    }

    public function testATimeReachesItsBounds(): void
    {
        self::assertSame([1, 1440], [new Scene('s', 'S', minutes: 1)->minutes, new Scene('s', 'S', minutes: 1440)->minutes]);
        self::assertSame([1, 1440], [self::preparation(minutes: 1)->minutes, self::preparation(minutes: 1440)->minutes]);
    }
}
