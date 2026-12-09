<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker;

use Tilttek\TokenMaker\Exception\InvalidToken;

/**
 * What is painted over the art of a token, row by row: the pixels outside its shape cleared to transparent, and its
 * ring. Every pixel is decided in whole numbers, by its centre: a pixel is inside a round token when its centre lies
 * inside the circle, so the same side always gives the same pixels.
 */
final readonly class Layout
{
    public const int MAX_SIDE = 2_048;

    /**
     * @param int<1, 2048> $side
     */
    private function __construct(
        public int $side,
        public Shape $shape,
        public int $ringWidth,
    ) {
    }

    /**
     * @throws InvalidToken when the side is out of 1 to 2 048, or the ring is wider than half the side
     */
    public static function of(int $side, Shape $shape, int $ringWidth = 0): self
    {
        if ($side < 1 || $side > self::MAX_SIDE) {
            throw InvalidToken::because(\sprintf('A token is 1 to %d pixels a side, not %d.', self::MAX_SIDE, $side));
        }

        if ($ringWidth < 0 || 2 * $ringWidth > $side) {
            throw InvalidToken::because(\sprintf('A ring is 0 to %d pixels wide on a token of %d, not %d.', intdiv($side, 2), $side, $ringWidth));
        }

        return new self($side, $shape, $ringWidth);
    }

    /**
     * The spans of every row, from the top: a row holds no span when nothing is painted on it.
     *
     * @return list<list<Span>>
     */
    public function rows(): array
    {
        $rows = [];

        for ($y = 0; $y < $this->side; ++$y) {
            $rows[] = Shape::Circle === $this->shape ? $this->circleRow($y) : $this->squareRow($y);
        }

        return $rows;
    }

    /**
     * In doubled units, the centre of the pixel (x, y) is (2x + 1, 2y + 1), the centre of the token is (side, side) and
     * its radius is side: the whole computation stays in integers.
     *
     * @return list<Span>
     */
    private function circleRow(int $y): array
    {
        $last = $this->side - 1;
        $dy = 2 * $y + 1 - $this->side;
        $left = $this->firstInside($this->side, $dy);
        $right = $last - $left;
        $spans = [];

        if ($left > 0) {
            $spans[] = new Span(0, $left - 1, Paint::Clear);
            $spans[] = new Span($right + 1, $last, Paint::Clear);
        }

        if (0 === $this->ringWidth) {
            return $spans;
        }

        $inner = $this->side - 2 * $this->ringWidth;

        // The doubled inner radius and the doubled distance of a row never have the same parity: never equal.
        if ($inner * $inner < $dy * $dy) {
            $spans[] = new Span($left, $right, Paint::Ring);

            return $spans;
        }

        // A ring of one pixel or more is two doubled units wide or more on every row: it always ends before the art.
        $innerLeft = $this->firstInside($inner, $dy);
        $spans[] = new Span($left, $innerLeft - 1, Paint::Ring);
        $spans[] = new Span($last - $innerLeft + 1, $right, Paint::Ring);

        return $spans;
    }

    /**
     * The first column whose centre lies inside the circle of this doubled radius, on the row at this doubled distance
     * from the centre, which the caller knows to be inside it.
     */
    private function firstInside(int $radius, int $dy): int
    {
        return intdiv($this->side - (int) sqrt($radius * $radius - $dy * $dy), 2);
    }

    /**
     * @return list<Span>
     */
    private function squareRow(int $y): array
    {
        $width = $this->ringWidth;
        $last = $this->side - 1;

        if (0 === $width) {
            return [];
        }

        if ($y < $width || $y > $last - $width) {
            return [new Span(0, $last, Paint::Ring)];
        }

        return [new Span(0, $width - 1, Paint::Ring), new Span($this->side - $width, $last, Paint::Ring)];
    }
}
