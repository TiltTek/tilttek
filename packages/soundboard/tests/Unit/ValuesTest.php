<?php

declare(strict_types=1);

namespace Tilttek\Soundboard\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;
use Tilttek\Soundboard\Effect;
use Tilttek\Soundboard\EffectLimits;
use Tilttek\Soundboard\Exception\InvalidSound;
use Tilttek\Soundboard\Layer;
use Tilttek\Soundboard\Text;
use Tilttek\Soundboard\Track;
use Tilttek\Soundboard\Volume;

#[CoversClass(Volume::class)]
#[CoversClass(Text::class)]
#[CoversClass(Effect::class)]
#[CoversClass(EffectLimits::class)]
#[CoversClass(Layer::class)]
#[CoversClass(Track::class)]
#[CoversClass(InvalidSound::class)]
final class ValuesTest extends TestCase
{
    public function testAVolumeIsZeroToFullAndHeardThroughAnotherRoundedDown(): void
    {
        self::assertSame(100, new Volume()->percent);
        self::assertTrue(new Volume(0)->isSilent());
        self::assertFalse(new Volume(1)->isSilent());
        self::assertSame(25, new Volume(50)->through(new Volume(50))->percent);
        self::assertSame(16, new Volume(33)->through(new Volume(50))->percent);
        self::assertSame(100, new Volume(100)->through(new Volume(100))->percent);
    }

    #[DataProvider('volumesOutOfBounds')]
    public function testAVolumeOutOfBoundsIsRefused(int $percent): void
    {
        $this->expectExceptionObject(InvalidSound::because(\sprintf('A volume is 0 to 100 percent, not %d.', $percent)));

        new Volume($percent);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function volumesOutOfBounds(): iterable
    {
        yield 'below silence' => [-1];
        yield 'above full' => [101];
    }

    public function testAnEffectKeepsWhatItIsGiven(): void
    {
        $effect = new Effect('door-slam', 'Door slams', 'sounds/door.ogg', 1_200, 40_000, new Volume(80), '🚪', true);

        self::assertSame('door-slam', $effect->key);
        self::assertSame('Door slams', $effect->name);
        self::assertSame('sounds/door.ogg', $effect->source);
        self::assertSame(1_200, $effect->milliseconds);
        self::assertSame(40_000, $effect->bytes);
        self::assertSame(80, $effect->volume->percent);
        self::assertSame('🚪', $effect->emoji);
        self::assertTrue($effect->hidden);
        self::assertSame('Door slams', $effect->nameShownTo(true));
        self::assertNull($effect->nameShownTo(false));
    }

    public function testAnEffectNotHiddenShowsItsNameToEveryone(): void
    {
        $effect = new Effect('roar', 'Roar', 'roar.ogg', 1, 1);

        self::assertSame('Roar', $effect->nameShownTo(false));
        self::assertSame(100, $effect->volume->percent);
        self::assertNull($effect->emoji);
        self::assertFalse($effect->hidden);
    }

    #[DataProvider('acceptedTexts')]
    public function testTextsAtTheirBoundsAreAccepted(string $key, string $name, ?string $emoji): void
    {
        $effect = new Effect($key, $name, str_repeat('s', 255), 1, 1, emoji: $emoji);

        self::assertSame($key, $effect->key);
        self::assertSame($name, $effect->name);
        self::assertSame($emoji, $effect->emoji);
    }

    /**
     * @return iterable<string, array{string, string, ?string}>
     */
    public static function acceptedTexts(): iterable
    {
        yield 'one character' => ['a', 'A', null];
        yield 'inner hyphen' => ['a-b', str_repeat('é', 80), '🎲'];
        yield 'longest key' => [str_repeat('k', 64), str_repeat('n', 80), "\u{1F468}\u{200D}\u{1F469}\u{200D}\u{1F467}"];
        yield 'emoji of 32 bytes' => ['k9', 'N', "\u{E9}".str_repeat("\u{301}", 15)];
    }

    #[DataProvider('refusedEffects')]
    public function testAnEffectOutOfItsShapeIsRefused(string $key, string $name, string $source, int $milliseconds, int $bytes, ?string $emoji, string $message): void
    {
        $this->expectExceptionObject(InvalidSound::because($message));

        new Effect($key, $name, $source, $milliseconds, $bytes, emoji: $emoji);
    }

    /**
     * @return iterable<string, array{string, string, string, int, int, ?string, string}>
     */
    public static function refusedEffects(): iterable
    {
        $key = 'The key of a sound is 1 to 64 lowercase letters, digits and inner hyphens, not %s.';
        yield 'empty key' => ['', 'N', 's', 1, 1, null, \sprintf($key, '""')];
        yield 'uppercase key' => ['A', 'N', 's', 1, 1, null, \sprintf($key, '"A"')];
        yield 'leading hyphen' => ['-a', 'N', 's', 1, 1, null, \sprintf($key, '"-a"')];
        yield 'trailing hyphen' => ['a-', 'N', 's', 1, 1, null, \sprintf($key, '"a-"')];
        yield 'key too long' => [str_repeat('k', 65), 'N', 's', 1, 1, null, \sprintf($key, '"'.str_repeat('k', 40).'…"')];
        yield 'empty name' => ['k', '', 's', 1, 1, null, 'The name of a sound is 1 to 80 characters on one line, not "".'];
        yield 'name too long' => ['k', str_repeat('n', 81), 's', 1, 1, null, 'The name of a sound is 1 to 80 characters on one line, not "'.str_repeat('n', 40).'…".'];
        yield 'name on two lines' => ['k', "a\nb", 's', 1, 1, null, 'The name of a sound is 1 to 80 characters on one line, not "a\nb".'];
        yield 'name not UTF-8' => ['k', "\xFF", 's', 1, 1, null, 'The name of a sound is 1 to 80 characters on one line, not "�".'];
        yield 'source too long' => ['k', 'N', str_repeat('s', 256), 1, 1, null, 'The source of a sound is 1 to 255 characters on one line, not "'.str_repeat('s', 40).'…".'];
        yield 'no duration' => ['k', 'N', 's', 0, 1, null, 'A sound lasts at least 1 millisecond, not 0.'];
        yield 'no size' => ['k', 'N', 's', 1, 0, null, 'A sound weighs at least 1 byte, not 0.'];
        yield 'empty emoji' => ['k', 'N', 's', 1, 1, '', 'The emoji of a sound is one visible character, not "".'];
        yield 'space emoji' => ['k', 'N', 's', 1, 1, ' ', 'The emoji of a sound is one visible character, not " ".'];
        yield 'two characters' => ['k', 'N', 's', 1, 1, 'ab', 'The emoji of a sound is one visible character, not "ab".'];
        yield 'emoji of 34 bytes' => ['k', 'N', 's', 1, 1, "\u{E9}".str_repeat("\u{301}", 16), "The emoji of a sound is one visible character, not \"\u{E9}".str_repeat("\u{301}", 16).'".'];
    }

    public function testTheLimitsDefaultToDiscords(): void
    {
        $limits = new EffectLimits();
        self::assertSame(5_200, $limits->milliseconds);
        self::assertSame(524_288, $limits->bytes);
    }

    #[DoesNotPerformAssertions]
    public function testASoundAtTheLimitsIsLetIn(): void
    {
        new EffectLimits(1, 1)->check(new Effect('k', 'N', 's', 1, 1));
    }

    #[DataProvider('overTheLimits')]
    public function testASoundOverTheLimitsIsRefused(int $milliseconds, int $bytes, string $message): void
    {
        $this->expectExceptionObject(InvalidSound::because($message));

        new EffectLimits(10, 20)->check(new Effect('k', 'N', 's', $milliseconds, $bytes));
    }

    /**
     * @return iterable<string, array{int, int, string}>
     */
    public static function overTheLimits(): iterable
    {
        yield 'too long' => [11, 20, 'The sound "k" lasts 11 milliseconds, more than the 10 allowed.'];
        yield 'too heavy' => [10, 21, 'The sound "k" weighs 21 bytes, more than the 20 allowed.'];
    }

    #[DataProvider('refusedLimits')]
    public function testLimitsBelowOneAreRefused(int $milliseconds, int $bytes): void
    {
        $this->expectExceptionObject(InvalidSound::because(\sprintf('The limits of a sound are at least 1 millisecond and 1 byte, not %d and %d.', $milliseconds, $bytes)));

        new EffectLimits($milliseconds, $bytes);
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function refusedLimits(): iterable
    {
        yield 'no duration' => [0, 1];
        yield 'no size' => [1, 0];
    }

    public function testALayerKeepsItsGapsAtTheirBounds(): void
    {
        $layer = new Layer('crow.ogg', 1, 3_600, new Volume(30));

        self::assertSame('crow.ogg', $layer->source);
        self::assertSame(1, $layer->minGap);
        self::assertSame(3_600, $layer->maxGap);
        self::assertSame(30, $layer->volume->percent);
        self::assertSame(100, new Layer('c', 5, 5)->volume->percent);
    }

    #[DataProvider('refusedGaps')]
    public function testALayerWithGapsOutOfBoundsIsRefused(int $min, int $max): void
    {
        $this->expectExceptionObject(InvalidSound::because(\sprintf('The gaps of a layer are 1 ≤ minimum ≤ maximum ≤ 3600 seconds, not %d and %d.', $min, $max)));

        new Layer('c', $min, $max);
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function refusedGaps(): iterable
    {
        yield 'no gap' => [0, 5];
        yield 'reversed' => [6, 5];
        yield 'longer than an hour' => [1, 3_601];
    }

    public function testALayerWithoutSourceIsRefused(): void
    {
        $this->expectExceptionObject(InvalidSound::because('The source of a layer is 1 to 255 characters on one line, not "".'));

        new Layer('', 1, 1);
    }

    public function testATrackKeepsItsFadesAndHidesItsName(): void
    {
        $track = new Track('Boss', 'boss.ogg', new Volume(70), 30_000, 0, true);

        self::assertSame('Boss', $track->name);
        self::assertSame('boss.ogg', $track->source);
        self::assertSame(70, $track->volume->percent);
        self::assertSame(30_000, $track->fadeIn);
        self::assertSame(0, $track->fadeOut);
        self::assertSame('Boss', $track->nameShownTo(true));
        self::assertNull($track->nameShownTo(false));

        $shown = new Track('Calm', 'calm.ogg', fadeOut: 30_000);
        self::assertSame('Calm', $shown->nameShownTo(false));
        self::assertSame(0, $shown->fadeIn);
        self::assertSame(30_000, $shown->fadeOut);
        self::assertSame(100, $shown->volume->percent);
        self::assertFalse($shown->hidden);
        self::assertSame(0, new Track('T', 't')->fadeOut);
    }

    #[DataProvider('refusedTracks')]
    public function testATrackOutOfItsShapeIsRefused(string $name, string $source, int $fadeIn, int $fadeOut, string $message): void
    {
        $this->expectExceptionObject(InvalidSound::because($message));

        new Track($name, $source, fadeIn: $fadeIn, fadeOut: $fadeOut);
    }

    /**
     * @return iterable<string, array{string, string, int, int, string}>
     */
    public static function refusedTracks(): iterable
    {
        yield 'negative fade in' => ['T', 's', -1, 0, 'A fade lasts 0 to 30000 milliseconds, not -1.'];
        yield 'long fade out' => ['T', 's', 0, 30_001, 'A fade lasts 0 to 30000 milliseconds, not 30001.'];
        yield 'no name' => ['', 's', 0, 0, 'The name of a track is 1 to 80 characters on one line, not "".'];
        yield 'no source' => ['T', '', 0, 0, 'The source of a track is 1 to 255 characters on one line, not "".'];
    }
}
