<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\TokenMaker\Colour;
use Tilttek\TokenMaker\Dimensions;
use Tilttek\TokenMaker\Exception\InvalidToken;
use Tilttek\TokenMaker\Ring;

#[CoversClass(Colour::class)]
#[CoversClass(Ring::class)]
#[CoversClass(Dimensions::class)]
#[CoversClass(InvalidToken::class)]
final class ValuesTest extends TestCase
{
    public function testAColourIsReadFromItsHexadecimalForm(): void
    {
        $colour = Colour::fromHex('#FF8000');

        self::assertSame([255, 128, 0], [$colour->red, $colour->green, $colour->blue]);
        self::assertSame('#ff8000', $colour->hex());
        self::assertSame('#0a0b1c', Colour::fromHex('#0a0b1c')->hex());
        self::assertSame(28, Colour::fromHex('#0a0b1c')->blue);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badColours(): iterable
    {
        yield 'no hash' => ['ff8000'];
        yield 'short' => ['#f80'];
        yield 'not hexadecimal' => ['#gg8000'];
        yield 'trailing' => ["#ff8000\n"];
        yield 'leading' => [' #ff8000'];
    }

    #[DataProvider('badColours')]
    public function testAColourOutOfItsFormIsRefused(string $hex): void
    {
        $this->expectException(InvalidToken::class);
        $this->expectExceptionMessageIsOrContains('A colour is written "#rrggbb", not');

        Colour::fromHex($hex);
    }

    public function testALongTextIsCutInTheMessage(): void
    {
        try {
            Colour::fromHex('b'.str_repeat('a', 40));
            self::fail('A colour of 41 letters was read.');
        } catch (InvalidToken $invalidToken) {
            self::assertSame('A colour is written "#rrggbb", not "b'.str_repeat('a', 39).'…".', $invalidToken->getMessage());
        }

        self::assertSame('"'.str_repeat('a', 40).'"', InvalidToken::quote(str_repeat('a', 40)));
        self::assertSame('"a/é"', InvalidToken::quote('a/é'));
    }

    public function testARingIsWideByAPercentOfTheSide(): void
    {
        $ring = new Ring(Colour::fromHex('#00ff00'));

        self::assertSame(5, $ring->percent);
        self::assertSame(10, $ring->width(200));
        self::assertSame(1, $ring->width(10));
        self::assertSame(40, new Ring($ring->colour, 20)->width(200));
        self::assertSame(2, new Ring($ring->colour, 1)->width(299));
    }

    public function testARingOutOfItsBoundsIsRefused(): void
    {
        foreach ([0, 21] as $percent) {
            try {
                new Ring(Colour::fromHex('#00ff00'), $percent);
                self::fail('A ring of '.$percent.' percent was made.');
            } catch (InvalidToken $refused) {
                self::assertSame('A ring is 1 to 20 percent of the side of the token, not '.$percent.'.', $refused->getMessage());
            }
        }

        self::assertSame(1, new Ring(Colour::fromHex('#00ff00'), 1)->percent);
        self::assertSame(20, new Ring(Colour::fromHex('#00ff00'), 20)->percent);
    }

    public function testDimensionsKeepTheirBounds(): void
    {
        $dimensions = new Dimensions(300, 200);

        self::assertSame([300, 200, 200], [$dimensions->width, $dimensions->height, $dimensions->shorter()]);
        self::assertSame(100, new Dimensions(100, 400)->shorter());
        self::assertSame(1, new Dimensions(1, 1)->shorter());
        self::assertSame(2_048, new Dimensions(8_192, 2_048)->shorter());
        self::assertSame(4_096, new Dimensions(4_096, 4_096)->shorter());
        self::assertSame(1, new Dimensions(1, 8_192)->shorter());
    }

    /**
     * @return iterable<string, array{int, int, string}>
     */
    public static function badDimensions(): iterable
    {
        yield 'no width' => [0, 10, 'An image is 1 to 8192 pixels a side, not 0 by 10.'];
        yield 'no height' => [10, 0, 'An image is 1 to 8192 pixels a side, not 10 by 0.'];
        yield 'too wide' => [8_193, 1, 'An image is 1 to 8192 pixels a side, not 8193 by 1.'];
        yield 'too high' => [1, 8_193, 'An image is 1 to 8192 pixels a side, not 1 by 8193.'];
        yield 'too many pixels' => [4_097, 4_096, 'An image holds at most 16777216 pixels, not 4097 by 4096.'];
    }

    #[DataProvider('badDimensions')]
    public function testDimensionsOutOfTheirBoundsAreRefused(int $width, int $height, string $message): void
    {
        $this->expectException(InvalidToken::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Dimensions($width, $height);
    }
}
