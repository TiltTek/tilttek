<?php

declare(strict_types=1);

namespace Tilttek\Soundboard\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Soundboard\Ambience;
use Tilttek\Soundboard\Crossfade;
use Tilttek\Soundboard\Exception\InvalidSound;
use Tilttek\Soundboard\LoopSpan;
use Tilttek\Soundboard\Loudness;
use Tilttek\Soundboard\PlaybackMode;
use Tilttek\Soundboard\Playlist;
use Tilttek\Soundboard\Track;
use Tilttek\Soundboard\Volume;

#[CoversClass(Ambience::class)]
#[CoversClass(Crossfade::class)]
#[CoversClass(LoopSpan::class)]
#[CoversClass(Loudness::class)]
#[CoversClass(Playlist::class)]
#[CoversClass(Track::class)]
final class SeamlessTest extends TestCase
{
    public function testALoopRepeatsAPartOfItsRecording(): void
    {
        $span = new LoopSpan(25, 48_025);
        self::assertSame([25, 48_025, 48_000, 0], [$span->start, $span->end, $span->period, $span->overlap]);

        $covered = new LoopSpan(25, 48_025, new Crossfade(500));
        self::assertSame([47_500, 500], [$covered->period, $covered->overlap]);

        // Half of a short loop at most.
        $short = new LoopSpan(0, 101, new Crossfade(500));
        self::assertSame([51, 50], [$short->period, $short->overlap]);
        self::assertSame(1, new LoopSpan(0, 1, new Crossfade(500))->period);
        self::assertSame(86_400_000, new LoopSpan(0, 86_400_000)->period);

        self::assertSame($span, new Ambience('Forest', 'forest.ogg', span: $span)->span);
        self::assertNull(new Ambience('Forest', 'forest.ogg')->span);
    }

    #[DataProvider('spans')]
    public function testASpanOutOfItsBoundsIsRefused(int $start, int $end): void
    {
        $this->expectExceptionObject(InvalidSound::because(\sprintf('A loop repeats from 0 milliseconds or later to a later end, 86400000 at most; not from %d to %d.', $start, $end)));

        new LoopSpan($start, $end);
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function spans(): iterable
    {
        yield 'before the recording' => [-1, 100];
        yield 'empty' => [100, 100];
        yield 'after a day' => [0, 86_400_001];
    }

    public function testACrossfadeOverlapsHalfOfTheShorterSoundAtMost(): void
    {
        $crossfade = new Crossfade(4_000);

        self::assertSame(4_000, $crossfade->overlap(180_000, 200_000));
        self::assertSame(1_500, $crossfade->overlap(3_001, 200_000));
        self::assertSame(1_500, $crossfade->overlap(200_000, 3_000));
        self::assertSame(0, $crossfade->overlap(1, 1));
        self::assertSame(0, new Crossfade()->overlap(180_000, 200_000));
        self::assertSame(30_000, new Crossfade(30_000)->milliseconds);
    }

    public function testTheTwoGainsKeepThePowerEven(): void
    {
        self::assertSame([0.0, 1.0], [Crossfade::in(0.0), Crossfade::out(0.0)]);
        self::assertSame([1.0, 0.0], [Crossfade::in(1.0), Crossfade::out(1.0)]);
        self::assertSame([0.0, 1.0], [Crossfade::in(-3.0), Crossfade::out(-3.0)]);
        self::assertSame([1.0, 0.0], [Crossfade::in(3.0), Crossfade::out(3.0)]);
        self::assertEqualsWithDelta(0.3827, Crossfade::in(0.25), 0.0001);
        self::assertEqualsWithDelta(0.9239, Crossfade::out(0.25), 0.0001);

        foreach ([0.1, 0.25, 0.5, 0.8] as $share) {
            self::assertEqualsWithDelta(1.0, Crossfade::in($share) ** 2 + Crossfade::out($share) ** 2, 1.0e-9);
        }
    }

    public function testATrackLouderThanTheLevelIsBroughtDownToIt(): void
    {
        $level = new Loudness(Loudness::BROADCAST);
        $loud = new Track('Loud', 'loud.ogg', new Volume(80), loudness: new Loudness(-17.0));
        $quiet = new Track('Quiet', 'quiet.ogg', new Volume(80), loudness: new Loudness(-30.0));
        $unmeasured = new Track('Unmeasured', 'unmeasured.ogg', new Volume(80));

        // 6 dB above the level: half the amplitude.
        self::assertSame(50, new Loudness(-17.0)->volumeFor($level)->percent);
        self::assertSame(10, new Loudness(-3.0)->volumeFor($level)->percent);
        self::assertSame(100, $level->volumeFor($level)->percent);
        self::assertSame(100, new Loudness(-30.0)->volumeFor($level)->percent);
        self::assertSame(0, new Loudness(0.0)->volumeFor(new Loudness(-70.0))->percent);

        $playlist = new Playlist('Travel', PlaybackMode::Sequential, [$loud, $quiet, $unmeasured], new Crossfade(4_000), $level);
        self::assertSame([40, 80, 80], array_map(static fn (Track $track): int => $playlist->volumeOf($track)->percent, $playlist->tracks));
        self::assertSame([4_000, $level], [$playlist->crossfade->milliseconds, $playlist->level]);

        $plain = new Playlist('Travel', PlaybackMode::Sequential, [$loud]);
        self::assertSame([80, 0, null], [$plain->volumeOf($loud)->percent, $plain->crossfade->milliseconds, $plain->level]);
    }

    #[DataProvider('refusals')]
    public function testAValueOutOfItsBoundsIsRefused(string $message, callable $build): void
    {
        $this->expectExceptionObject(InvalidSound::because($message));

        $build();
    }

    /**
     * @return iterable<string, array{string, callable(): mixed}>
     */
    public static function refusals(): iterable
    {
        yield 'a crossfade under zero' => ['A crossfade lasts 0 to 30000 milliseconds, not -1.', static fn (): Crossfade => new Crossfade(-1)];
        yield 'a crossfade too long' => ['A crossfade lasts 0 to 30000 milliseconds, not 30001.', static fn (): Crossfade => new Crossfade(30_001)];
        yield 'an empty sound that ends' => ['A sound to crossfade lasts 1 millisecond or more, not 0.', static fn (): int => new Crossfade()->overlap(0, 1)];
        yield 'an empty sound that starts' => ['A sound to crossfade lasts 1 millisecond or more, not 0.', static fn (): int => new Crossfade()->overlap(1, 0)];
        yield 'a share that is no number' => ['A share of a crossfade is a number from 0 to 1.', static fn (): float => Crossfade::out(\NAN)];
        yield 'too loud' => ['A loudness is -70 to 0 LUFS, not 0.1.', static fn (): Loudness => new Loudness(0.1)];
        yield 'under the silence' => ['A loudness is -70 to 0 LUFS, not -70.1.', static fn (): Loudness => new Loudness(-70.1)];
        yield 'no number' => ['A loudness is -70 to 0 LUFS, not NaN.', static fn (): Loudness => new Loudness(\NAN)];
    }

    public function testTheBoundsOfALoudnessAreTaken(): void
    {
        self::assertSame([-70.0, 0.0], [new Loudness(-70.0)->lufs, new Loudness(0.0)->lufs]);
    }
}
