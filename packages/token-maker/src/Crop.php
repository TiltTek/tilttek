<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker;

use Tilttek\TokenMaker\Exception\InvalidToken;

/**
 * The square of the source image a token keeps, in pixels of the source, and whether the art is mirrored so that it
 * faces the way the other tokens of the sheet face. A crop is moved and zoomed the way it is dragged and scrolled, and
 * stays inside its image.
 */
final readonly class Crop
{
    public const int MIN_ZOOM = 10;

    public const int MAX_ZOOM = 1_000;

    /**
     * @throws InvalidToken when the square does not lie inside the image
     */
    public function __construct(
        public int $x,
        public int $y,
        public int $side,
        public Dimensions $image,
        public bool $mirrored = false,
    ) {
        if ($side < 1 || $x < 0 || $y < 0 || $x + $side > $image->width || $y + $side > $image->height) {
            throw InvalidToken::because(\sprintf('A crop of %d pixels at (%d, %d) does not lie inside an image of %d by %d.', $side, $x, $y, $image->width, $image->height));
        }
    }

    /**
     * The largest square of the image, in its middle: where the framing starts.
     */
    public static function centred(Dimensions $image): self
    {
        $side = $image->shorter();

        return new self(intdiv($image->width - $side, 2), intdiv($image->height - $side, 2), $side, $image);
    }

    /**
     * The crop dragged by this many pixels of the source, stopped at the edges of the image.
     */
    public function moveBy(int $dx, int $dy): self
    {
        return new self(
            $this->clamp($this->x + $dx, $this->image->width - $this->side),
            $this->clamp($this->y + $dy, $this->image->height - $this->side),
            $this->side,
            $this->image,
            $this->mirrored,
        );
    }

    /**
     * The crop zoomed around its centre: 200 shows the art twice as large, 50 half as large. The square never grows past
     * the shorter side of the image, nor shrinks under one pixel, and is pushed back inside the image when it would
     * leave it.
     *
     * @throws InvalidToken when the percent is not between 10 and 1 000
     */
    public function zoom(int $percent): self
    {
        if ($percent < self::MIN_ZOOM || $percent > self::MAX_ZOOM) {
            throw InvalidToken::because(\sprintf('A zoom is %d to %d percent, not %d.', self::MIN_ZOOM, self::MAX_ZOOM, $percent));
        }

        $side = min(max(1, intdiv($this->side * 100, $percent)), $this->image->shorter());
        $centreX = $this->x + intdiv($this->side, 2);
        $centreY = $this->y + intdiv($this->side, 2);

        return new self(
            $this->clamp($centreX - intdiv($side, 2), $this->image->width - $side),
            $this->clamp($centreY - intdiv($side, 2), $this->image->height - $side),
            $side,
            $this->image,
            $this->mirrored,
        );
    }

    /**
     * The same square, the art turned to face the other way.
     */
    public function flipped(): self
    {
        return new self($this->x, $this->y, $this->side, $this->image, !$this->mirrored);
    }

    private function clamp(int $value, int $max): int
    {
        return min(max(0, $value), $max);
    }
}
