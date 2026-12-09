<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker;

use Tilttek\TokenMaker\Exception\InvalidToken;

/**
 * The width and the height of a source image, in pixels: at most 8 192 a side and 16 777 216 pixels in all.
 */
final readonly class Dimensions
{
    public const int MAX_SIDE = 8_192;

    public const int MAX_PIXELS = 16_777_216;

    /**
     * @throws InvalidToken when a side is out of 1 to 8 192, or the image holds more than 16 777 216 pixels
     */
    public function __construct(
        public int $width,
        public int $height,
    ) {
        if ($width < 1 || $height < 1 || $width > self::MAX_SIDE || $height > self::MAX_SIDE) {
            throw InvalidToken::because(\sprintf('An image is 1 to %d pixels a side, not %d by %d.', self::MAX_SIDE, $width, $height));
        }

        if ($width * $height > self::MAX_PIXELS) {
            throw InvalidToken::because(\sprintf('An image holds at most %d pixels, not %d by %d.', self::MAX_PIXELS, $width, $height));
        }
    }

    /**
     * The shorter side: the largest square the image holds.
     */
    public function shorter(): int
    {
        return min($this->width, $this->height);
    }
}
