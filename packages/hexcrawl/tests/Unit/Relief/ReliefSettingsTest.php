<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Relief;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Exception\HexcrawlExceptionInterface;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;
use Tilttek\Hexcrawl\Relief\Octave;
use Tilttek\Hexcrawl\Relief\ReliefSettings;

#[CoversClass(ReliefSettings::class)]
#[CoversClass(Octave::class)]
#[CoversClass(Limits::class)]
#[CoversClass(InvalidMap::class)]
final class ReliefSettingsTest extends TestCase
{
    public function testSettingsAreKeptWithTheMapAndReadBack(): void
    {
        $settings = new ReliefSettings('s', 30, 20, OffsetLayout::EvenColumns, [new Octave(16, 300), new Octave(2, 40)], -150);

        self::assertSame([
            'seed' => 's',
            'columns' => 30,
            'rows' => 20,
            'layout' => 'even-q',
            'baseAltitude' => -150,
            'octaves' => [['wavelength' => 16, 'amplitude' => 300], ['wavelength' => 2, 'amplitude' => 40]],
        ], $settings->toArray());
        self::assertEquals($settings, ReliefSettings::fromArray($settings->toArray()));
    }

    public function testTheProfilesCompareOnTheSameSeed(): void
    {
        $broad = ReliefSettings::broadRegions('same', 10, 8, OffsetLayout::OddRows);
        $rugged = ReliefSettings::rugged('same', 10, 8, OffsetLayout::OddRows);

        self::assertEquals([new Octave(32, 600), new Octave(8, 120)], $broad->octaves);
        self::assertEquals([new Octave(16, 300), new Octave(4, 250), new Octave(2, 120)], $rugged->octaves);
        self::assertSame([0, 'same', 10, 8, OffsetLayout::OddRows], [$broad->baseAltitude, $broad->seed, $broad->columns, $broad->rows, $broad->layout]);
        self::assertSame([0, 'same', 10, 8, OffsetLayout::OddRows], [$rugged->baseAltitude, $rugged->seed, $rugged->columns, $rugged->rows, $rugged->layout]);
    }

    public function testOneOctaveChangesAndTheOthersStay(): void
    {
        $settings = new ReliefSettings('s', 5, 5, OffsetLayout::OddRows, [new Octave(16, 300), new Octave(2, 40)], 7);
        $finer = $settings->withOctave(1, new Octave(1, 80));

        self::assertEquals([new Octave(16, 300), new Octave(1, 80)], $finer->octaves);
        self::assertSame(['s', 5, 5, OffsetLayout::OddRows, 7], [$finer->seed, $finer->columns, $finer->rows, $finer->layout, $finer->baseAltitude]);
        self::assertEquals([new Octave(16, 300), new Octave(2, 40)], $settings->octaves, 'the settings kept are left alone');
        self::assertEquals([new Octave(8, 100), new Octave(2, 40)], $settings->withOctave(0, new Octave(8, 100))->octaves);
    }

    public function testThereIsNoOctaveBeyondTheLast(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The relief has no octave 1.');

        new ReliefSettings('s', 5, 5, OffsetLayout::OddRows, [new Octave(16, 300)])->withOctave(1, new Octave(1, 1));
    }

    /**
     * @return iterable<string, array{callable(): mixed, string}>
     */
    public static function invalidSettings(): iterable
    {
        $octaves = [new Octave(4, 10)];

        yield 'empty seed' => [static fn (): ReliefSettings => new ReliefSettings('', 5, 5, OffsetLayout::OddRows, $octaves), 'A seed is 1 to 64 bytes of valid UTF-8.'];
        yield 'long seed' => [static fn (): ReliefSettings => new ReliefSettings(str_repeat('x', 65), 5, 5, OffsetLayout::OddRows, $octaves), 'A seed is 1 to 64 bytes of valid UTF-8.'];
        yield 'binary seed' => [static fn (): ReliefSettings => new ReliefSettings("\xFF\xFE", 5, 5, OffsetLayout::OddRows, $octaves), 'A seed is 1 to 64 bytes of valid UTF-8.'];
        yield 'no column' => [static fn (): ReliefSettings => new ReliefSettings('s', 0, 5, OffsetLayout::OddRows, $octaves), 'The columns of a map must be from 1 to 512, 0 given.'];
        yield 'too many columns' => [static fn (): ReliefSettings => new ReliefSettings('s', 513, 5, OffsetLayout::OddRows, $octaves), 'The columns of a map must be from 1 to 512, 513 given.'];
        yield 'no row' => [static fn (): ReliefSettings => new ReliefSettings('s', 5, 0, OffsetLayout::OddRows, $octaves), 'The rows of a map must be from 1 to 512, 0 given.'];
        yield 'too many rows' => [static fn (): ReliefSettings => new ReliefSettings('s', 5, 513, OffsetLayout::OddRows, $octaves), 'The rows of a map must be from 1 to 512, 513 given.'];
        yield 'no octave' => [static fn (): ReliefSettings => new ReliefSettings('s', 5, 5, OffsetLayout::OddRows, []), 'The octaves of a relief must be from 1 to 8, 0 given.'];
        yield 'too many octaves' => [static fn (): ReliefSettings => new ReliefSettings('s', 5, 5, OffsetLayout::OddRows, array_fill(0, 9, new Octave(1, 1))), 'The octaves of a relief must be from 1 to 8, 9 given.'];
        yield 'too low' => [static fn (): ReliefSettings => new ReliefSettings('s', 5, 5, OffsetLayout::OddRows, $octaves, -100_001), 'The base altitude must be from -100000 to 100000, -100001 given.'];
        yield 'too high' => [static fn (): ReliefSettings => new ReliefSettings('s', 5, 5, OffsetLayout::OddRows, $octaves, 100_001), 'The base altitude must be from -100000 to 100000, 100001 given.'];
        yield 'flat wave' => [static fn (): Octave => new Octave(0, 10), 'The wavelength of an octave must be from 1 to 512, 0 given.'];
        yield 'long wave' => [static fn (): Octave => new Octave(513, 10), 'The wavelength of an octave must be from 1 to 512, 513 given.'];
        yield 'negative amplitude' => [static fn (): Octave => new Octave(4, -1), 'The amplitude of an octave must be from 0 to 10000, -1 given.'];
        yield 'high amplitude' => [static fn (): Octave => new Octave(4, 10_001), 'The amplitude of an octave must be from 0 to 10000, 10001 given.'];
        yield 'missing key' => [static fn (): ReliefSettings => ReliefSettings::fromArray(['seed' => 's']), 'Relief settings are written as {"seed", "columns", "rows", "layout", "baseAltitude", "octaves"}.'];
        yield 'unknown layout' => [static fn (): ReliefSettings => ReliefSettings::fromArray(['layout' => 'spiral'] + new ReliefSettings('s', 5, 5, OffsetLayout::OddRows, $octaves)->toArray()), 'Relief settings are written as'];
        yield 'octaves as a map' => [static fn (): ReliefSettings => ReliefSettings::fromArray(['octaves' => ['a' => ['wavelength' => 1, 'amplitude' => 1]]] + new ReliefSettings('s', 5, 5, OffsetLayout::OddRows, $octaves)->toArray()), 'Relief settings are written as'];
        yield 'octave not an array' => [static fn (): ReliefSettings => ReliefSettings::fromArray(['octaves' => [3]] + new ReliefSettings('s', 5, 5, OffsetLayout::OddRows, $octaves)->toArray()), 'An octave is written as {"wavelength": int, "amplitude": int}.'];
        yield 'octave without amplitude' => [static fn (): ReliefSettings => ReliefSettings::fromArray(['octaves' => [['wavelength' => 1]]] + new ReliefSettings('s', 5, 5, OffsetLayout::OddRows, $octaves)->toArray()), 'An octave is written as'];
        yield 'octave without wavelength' => [static fn (): ReliefSettings => ReliefSettings::fromArray(['octaves' => [['amplitude' => 1]]] + new ReliefSettings('s', 5, 5, OffsetLayout::OddRows, $octaves)->toArray()), 'An octave is written as'];
    }

    /**
     * @param callable(): mixed $make
     */
    #[DataProvider('invalidSettings')]
    public function testSettingsOutOfTheirBoundsAreRefused(callable $make, string $message): void
    {
        $this->expectException(HexcrawlExceptionInterface::class);
        $this->expectExceptionMessageIsOrContains($message);

        $make();
    }

    public function testTheBoundsThemselvesAreAccepted(): void
    {
        $settings = new ReliefSettings(str_repeat('x', 64), 512, 1, OffsetLayout::OddRows, array_fill(0, 8, new Octave(512, 10_000)), -100_000);
        $other = new ReliefSettings('s', 1, 512, OffsetLayout::OddRows, [new Octave(1, 0)], 100_000);

        self::assertSame([512, 1, 8, -100_000], [$settings->columns, $settings->rows, \count($settings->octaves), $settings->baseAltitude]);
        self::assertSame([1, 512, 100_000], [$other->columns, $other->rows, $other->baseAltitude]);
    }

    public function testEachKeyOfTheArrayIsChecked(): void
    {
        $valid = new ReliefSettings('s', 5, 5, OffsetLayout::OddRows, [new Octave(4, 10)])->toArray();
        foreach (['seed' => 1, 'columns' => '5', 'rows' => '5', 'layout' => 3, 'baseAltitude' => '0', 'octaves' => 'none'] as $key => $wrong) {
            try {
                ReliefSettings::fromArray([$key => $wrong] + $valid);
                self::fail(\sprintf('The key %s of the wrong type is accepted.', $key));
            } catch (InvalidMap $exception) {
                self::assertStringStartsWith('Relief settings are written as', $exception->getMessage());
            }
        }
    }
}
