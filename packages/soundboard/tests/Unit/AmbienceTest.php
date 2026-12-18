<?php

declare(strict_types=1);

namespace Tilttek\Soundboard\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tilttek\Soundboard\Ambience;
use Tilttek\Soundboard\AmbienceScheduler;
use Tilttek\Soundboard\Cue;
use Tilttek\Soundboard\Exception\InvalidSound;
use Tilttek\Soundboard\Layer;
use Tilttek\Soundboard\Volume;

#[CoversClass(Ambience::class)]
#[CoversClass(AmbienceScheduler::class)]
#[CoversClass(Cue::class)]
final class AmbienceTest extends TestCase
{
    public function testAnAmbienceKeepsItsLoopAndItsLayers(): void
    {
        $crow = new Layer('crow.ogg', 20, 90);
        $ambience = new Ambience('Forest', 'forest.ogg', [$crow], new Volume(60));

        self::assertSame('Forest', $ambience->name);
        self::assertSame('forest.ogg', $ambience->loop);
        self::assertSame([$crow], $ambience->layers);
        self::assertSame(60, $ambience->loopVolume->percent);
        self::assertSame(100, new Ambience('A', 'a')->loopVolume->percent);
        self::assertCount(20, new Ambience('A', 'a', array_fill(0, 20, $crow))->layers);
    }

    #[DataProvider('refusedAmbiences')]
    public function testAnAmbienceOutOfItsShapeIsRefused(string $name, string $loop, int $layers, string $message): void
    {
        $this->expectExceptionObject(InvalidSound::because($message));

        new Ambience($name, $loop, array_fill(0, $layers, new Layer('c', 1, 1)));
    }

    /**
     * @return iterable<string, array{string, string, int, string}>
     */
    public static function refusedAmbiences(): iterable
    {
        yield 'no name' => ['', 'a', 0, 'The name of an ambience is 1 to 80 characters on one line, not "".'];
        yield 'no loop' => ['A', '', 0, 'The loop of an ambience is 1 to 255 characters on one line, not "".'];
        yield 'too many layers' => ['A', 'a', 21, 'An ambience has at most 20 layers, not 21.'];
    }

    public function testCuesFollowTheGapsInsideTheStretchBySecondThenByLayer(): void
    {
        $bell = new Layer('bell', 10, 10);
        $drip = new Layer('drip', 5, 5);
        $plan = new AmbienceScheduler()->plan(new Ambience('Cave', 'cave', [$bell, $drip]), 0, 20);

        self::assertSame(
            [[5, 'drip'], [10, 'bell'], [10, 'drip'], [15, 'drip']],
            array_map(static fn (Cue $cue): array => [$cue->second, $cue->layer->source], $plan),
        );
    }

    public function testThePlanStartsAtItsFirstSecond(): void
    {
        $plan = new AmbienceScheduler()->plan(new Ambience('Cave', 'cave', [new Layer('drip', 5, 5)]), 3, 14);

        self::assertSame([8, 13], array_map(static fn (Cue $cue): int => $cue->second, $plan));
    }

    public function testDrawnGapsStayInsideTheirBoundsAndASeedReplaysTheScene(): void
    {
        $ambience = new Ambience('Tavern', 'tavern', [new Layer('laugh', 2, 7)]);
        $plan = new AmbienceScheduler(new Randomizer(new Mt19937(7)))->plan($ambience, 0, 1_000);
        $again = new AmbienceScheduler(new Randomizer(new Mt19937(7)))->plan($ambience, 0, 1_000);

        $seconds = array_map(static fn (Cue $cue): int => $cue->second, $plan);
        self::assertSame($seconds, array_map(static fn (Cue $cue): int => $cue->second, $again));
        $previous = 0;
        $gaps = [];
        foreach ($seconds as $second) {
            $gaps[$second - $previous] = true;
            $previous = $second;
        }
        ksort($gaps);
        self::assertSame([2, 3, 4, 5, 6, 7], array_keys($gaps));
        self::assertLessThan(1_000, $previous);
        self::assertGreaterThanOrEqual(993, $previous);
    }

    public function testAnEmptyStretchAndADayArePlanned(): void
    {
        $ambience = new Ambience('Cave', 'cave', [new Layer('drip', 3_600, 3_600)]);
        $scheduler = new AmbienceScheduler();

        self::assertSame([], $scheduler->plan($ambience, 0, 0));
        self::assertCount(23, $scheduler->plan($ambience, 1, 86_401));
    }

    #[DataProvider('refusedStretches')]
    public function testAStretchOutOfBoundsIsRefused(int $from, int $to): void
    {
        $this->expectExceptionObject(InvalidSound::because(\sprintf('A plan covers 0 to 86400 seconds from a second at least 0, not %d to %d.', $from, $to)));

        new AmbienceScheduler()->plan(new Ambience('A', 'a'), $from, $to);
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function refusedStretches(): iterable
    {
        yield 'before the scene' => [-1, 5];
        yield 'reversed' => [5, 4];
        yield 'longer than a day' => [0, 86_401];
    }
}
