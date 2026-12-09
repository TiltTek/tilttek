<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\TokenMaker\Exception\InvalidToken;
use Tilttek\TokenMaker\Layout;
use Tilttek\TokenMaker\Paint;
use Tilttek\TokenMaker\Shape;
use Tilttek\TokenMaker\Span;

#[CoversClass(Layout::class)]
#[CoversClass(Span::class)]
final class LayoutTest extends TestCase
{
    /**
     * The layout drawn a row a line: "." cleared, "o" the ring, " " the art.
     *
     * @return list<string>
     */
    private function draw(Layout $layout): array
    {
        $lines = [];

        foreach ($layout->rows() as $spans) {
            $line = str_repeat(' ', $layout->side);
            $previous = -1;

            foreach ($spans as $span) {
                self::assertLessThanOrEqual($span->to, $span->from, 'A span holds one pixel at least.');

                for ($x = $span->from; $x <= $span->to; ++$x) {
                    self::assertSame(' ', $line[$x], 'Two spans paint the same pixel.');
                    $line[$x] = Paint::Clear === $span->paint ? '.' : 'o';
                }

                $previous = max($previous, $span->to);
            }

            self::assertLessThan($layout->side, $previous, 'A span ends inside the row.');
            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * The same picture, from the definition: a pixel is inside a circle when its centre is.
     *
     * @return list<string>
     */
    private function expected(int $side, Shape $shape, int $ring): array
    {
        $lines = [];
        $centre = $side / 2;
        $inner = $centre - $ring;

        for ($y = 0; $y < $side; ++$y) {
            $line = '';

            for ($x = 0; $x < $side; ++$x) {
                if (Shape::Square === $shape) {
                    $edge = min($x, $y, $side - 1 - $x, $side - 1 - $y);
                    $line .= $edge < $ring ? 'o' : ' ';

                    continue;
                }

                $distance = ($x + 0.5 - $centre) ** 2 + ($y + 0.5 - $centre) ** 2;
                $line .= $distance > $centre ** 2 ? '.' : ($ring > 0 && $distance > $inner ** 2 ? 'o' : ' ');
            }

            $lines[] = $line;
        }

        return $lines;
    }

    public function testARoundTokenIsCutAndRingedPixelByPixel(): void
    {
        self::assertSame([
            '..oooo..',
            '.o    o.',
            'o      o',
            'o      o',
            'o      o',
            'o      o',
            '.o    o.',
            '..oooo..',
        ], $this->draw(Layout::of(8, Shape::Circle, 1)));

        self::assertSame([
            '.   .',
            '     ',
            '     ',
            '     ',
            '.   .',
        ], $this->draw(Layout::of(5, Shape::Circle)));
    }

    public function testASquareTokenKeepsItsCornersAndFramesItsRing(): void
    {
        self::assertSame([
            'oooooo',
            'oooooo',
            'oo  oo',
            'oo  oo',
            'oooooo',
            'oooooo',
        ], $this->draw(Layout::of(6, Shape::Square, 2)));

        self::assertSame(['', '', ''], array_map(trim(...), $this->draw(Layout::of(3, Shape::Square))));
        self::assertSame([[], [], []], Layout::of(3, Shape::Square)->rows());
    }

    public function testEveryLayoutMatchesTheDefinition(): void
    {
        foreach ([Shape::Circle, Shape::Square] as $shape) {
            for ($side = 1; $side <= 24; ++$side) {
                for ($ring = 0; 2 * $ring <= $side; ++$ring) {
                    $layout = Layout::of($side, $shape, $ring);

                    self::assertSame([$side, $shape, $ring], [$layout->side, $layout->shape, $layout->ringWidth]);
                    self::assertSame($this->expected($side, $shape, $ring), $this->draw($layout), \sprintf('%s of %d, ring %d', $shape->value, $side, $ring));
                }
            }
        }
    }

    public function testALargeRoundTokenMatchesTheDefinition(): void
    {
        self::assertSame($this->expected(301, Shape::Circle, 15), $this->draw(Layout::of(301, Shape::Circle, 15)));
    }

    public function testALayoutOutOfItsBoundsIsRefused(): void
    {
        $refusals = [
            [0, 0, 'A token is 1 to 2048 pixels a side, not 0.'],
            [2_049, 0, 'A token is 1 to 2048 pixels a side, not 2049.'],
            [10, -1, 'A ring is 0 to 5 pixels wide on a token of 10, not -1.'],
            [11, 6, 'A ring is 0 to 5 pixels wide on a token of 11, not 6.'],
        ];

        foreach ($refusals as [$side, $ring, $message]) {
            try {
                Layout::of($side, Shape::Circle, $ring);
                self::fail($message);
            } catch (InvalidToken $refused) {
                self::assertSame($message, $refused->getMessage());
            }
        }

        self::assertSame(1, Layout::of(1, Shape::Circle)->side);
        self::assertSame(2_048, Layout::of(2_048, Shape::Circle)->side);
        self::assertSame(5, Layout::of(10, Shape::Circle, 5)->ringWidth);
    }
}
