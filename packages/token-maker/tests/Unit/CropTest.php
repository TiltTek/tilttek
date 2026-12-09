<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\TokenMaker\Crop;
use Tilttek\TokenMaker\Dimensions;
use Tilttek\TokenMaker\Exception\InvalidToken;

#[CoversClass(Crop::class)]
final class CropTest extends TestCase
{
    /**
     * @return array{int, int, int, bool}
     */
    private function of(Crop $crop): array
    {
        return [$crop->x, $crop->y, $crop->side, $crop->mirrored];
    }

    public function testTheFramingStartsOnTheLargestSquareInTheMiddle(): void
    {
        self::assertSame([50, 0, 200, false], $this->of(Crop::centred(new Dimensions(300, 200))));
        self::assertSame([0, 51, 101, false], $this->of(Crop::centred(new Dimensions(101, 203))));
        self::assertSame([0, 0, 7, false], $this->of(Crop::centred(new Dimensions(7, 7))));
    }

    /**
     * @return iterable<string, array{int, int, int}>
     */
    public static function outside(): iterable
    {
        yield 'no side' => [0, 0, 0];
        yield 'left of the image' => [-1, 0, 10];
        yield 'above the image' => [0, -1, 10];
        yield 'past the right' => [91, 0, 10];
        yield 'past the bottom' => [0, 41, 10];
    }

    #[DataProvider('outside')]
    public function testACropOutsideItsImageIsRefused(int $x, int $y, int $side): void
    {
        $this->expectException(InvalidToken::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('A crop of %d pixels at (%d, %d) does not lie inside an image of 100 by 50.', $side, $x, $y));

        new Crop($x, $y, $side, new Dimensions(100, 50));
    }

    public function testACropMayTouchEveryEdge(): void
    {
        $image = new Dimensions(100, 50);

        self::assertSame([90, 40, 10, true], $this->of(new Crop(90, 40, 10, $image, true)));
        self::assertSame([0, 0, 50, false], $this->of(new Crop(0, 0, 50, $image)));
    }

    public function testACropIsDraggedAndStopsAtTheEdges(): void
    {
        $crop = new Crop(10, 5, 20, new Dimensions(100, 50))->flipped();

        self::assertSame([15, 2, 20, true], $this->of($crop->moveBy(5, -3)));
        self::assertSame([0, 0, 20, true], $this->of($crop->moveBy(-500, -500)));
        self::assertSame([80, 30, 20, true], $this->of($crop->moveBy(500, 500)));
        self::assertSame([10, 5, 20, false], $this->of($crop->flipped()->moveBy(0, 0)));
    }

    public function testACropIsZoomedAroundItsCentre(): void
    {
        $image = new Dimensions(400, 300);
        $crop = new Crop(100, 100, 100, $image, true);

        self::assertSame([125, 125, 50, true], $this->of($crop->zoom(200)));
        self::assertSame([50, 50, 200, true], $this->of($crop->zoom(50)));
        self::assertSame([100, 100, 100, true], $this->of($crop->zoom(100)));
        self::assertSame([0, 0, 300, true], $this->of($crop->zoom(10)), 'never larger than the shorter side, pushed back inside');
        self::assertSame([145, 145, 10, true], $this->of($crop->zoom(1_000)));
        self::assertSame([3, 3, 1, false], $this->of(new Crop(0, 0, 7, $image)->zoom(1_000)), 'never under one pixel');
    }

    public function testAZoomPushedPastTheBottomRightComesBackInside(): void
    {
        $crop = new Crop(80, 80, 20, new Dimensions(100, 100));

        self::assertSame([60, 60, 40, false], $this->of($crop->zoom(50)));
    }

    public function testAZoomOutOfItsBoundsIsRefused(): void
    {
        $crop = Crop::centred(new Dimensions(100, 100));

        foreach ([9, 1_001] as $percent) {
            try {
                $crop->zoom($percent);
                self::fail('A zoom of '.$percent.' percent was taken.');
            } catch (InvalidToken $refused) {
                self::assertSame('A zoom is 10 to 1000 percent, not '.$percent.'.', $refused->getMessage());
            }
        }
    }
}
