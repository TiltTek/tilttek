<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker;

use Tilttek\TokenMaker\Exception\InvalidToken;

/**
 * An opaque colour, written "#rrggbb": the colour of a ring.
 */
final readonly class Colour
{
    /**
     * @param int<0, 255> $red
     * @param int<0, 255> $green
     * @param int<0, 255> $blue
     */
    private function __construct(
        public int $red,
        public int $green,
        public int $blue,
    ) {
    }

    /**
     * @throws InvalidToken when the text is not "#" and six hexadecimal digits
     */
    public static function fromHex(string $hex): self
    {
        if (1 !== preg_match('/\A#[0-9a-f]{6}\z/i', $hex)) {
            throw InvalidToken::because(\sprintf('A colour is written "#rrggbb", not %s.', InvalidToken::quote($hex)));
        }

        return new self(self::byte($hex, 1), self::byte($hex, 3), self::byte($hex, 5));
    }

    /**
     * The byte of the two hexadecimal digits at this offset, which the caller checked.
     *
     * @return int<0, 255>
     */
    private static function byte(string $hex, int $offset): int
    {
        return \ord(pack('H2', substr($hex, $offset))[0]);
    }

    /**
     * The colour written "#rrggbb", in lower case.
     */
    public function hex(): string
    {
        return \sprintf('#%02x%02x%02x', $this->red, $this->green, $this->blue);
    }
}
