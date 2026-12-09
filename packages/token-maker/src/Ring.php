<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker;

use Tilttek\TokenMaker\Exception\InvalidToken;

/**
 * The coloured ring around the art: its colour, and its width as a percent of the side of the token, so that the same
 * template gives the same ring at every size.
 */
final readonly class Ring
{
    public const int MAX_PERCENT = 20;

    /**
     * @throws InvalidToken when the percent is not between 1 and 20
     */
    public function __construct(
        public Colour $colour,
        public int $percent = 5,
    ) {
        if ($percent < 1 || $percent > self::MAX_PERCENT) {
            throw InvalidToken::because(\sprintf('A ring is 1 to %d percent of the side of the token, not %d.', self::MAX_PERCENT, $percent));
        }
    }

    /**
     * The width of the ring in pixels on a token of this side: at least one pixel.
     */
    public function width(int $side): int
    {
        return max(1, intdiv($side * $this->percent, 100));
    }
}
