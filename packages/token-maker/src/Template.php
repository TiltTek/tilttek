<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker;

use Random\Randomizer;
use Tilttek\TokenMaker\Exception\InvalidToken;

/**
 * A reusable token: its name, its shape, its ring or none, the squares of the map it covers, and the set of images a
 * token placed from it draws one of, so that the ten goblins of an encounter do not all wear the same face.
 */
final readonly class Template
{
    public const int MAX_NAME = 100;

    public const int MAX_SQUARES = 4;

    public const int MAX_IMAGES = 100;

    public const int MAX_IMAGE = 255;

    public const int MIN_PIXELS_PER_SQUARE = 16;

    public const int MAX_PIXELS_PER_SQUARE = 512;

    /**
     * @param list<string> $images the references of the images, as the application stores them
     *
     * @throws InvalidToken when the name, the squares or the images are out of their bounds
     */
    public function __construct(
        public string $name,
        public Shape $shape = Shape::Circle,
        public ?Ring $ring = null,
        public int $squares = 1,
        public array $images = [],
    ) {
        if ('' === trim($name) || \strlen($name) > self::MAX_NAME || 1 !== preg_match('/\A[^\p{Cc}]+\z/u', $name)) {
            throw InvalidToken::because(\sprintf('A template is named by 1 to %d bytes of text without control characters, not %s.', self::MAX_NAME, InvalidToken::quote($name)));
        }

        if ($squares < 1 || $squares > self::MAX_SQUARES) {
            throw InvalidToken::because(\sprintf('A token covers 1 to %d squares a side, not %d.', self::MAX_SQUARES, $squares));
        }

        if (\count($images) > self::MAX_IMAGES) {
            throw InvalidToken::because(\sprintf('A template draws from at most %d images, not %d.', self::MAX_IMAGES, \count($images)));
        }

        $seen = [];

        foreach ($images as $image) {
            if ('' === $image || \strlen($image) > self::MAX_IMAGE || 1 !== preg_match('/\A[^\p{Cc}]+\z/u', $image)) {
                throw InvalidToken::because(\sprintf('An image is referred to by 1 to %d bytes of text without control characters, not %s.', self::MAX_IMAGE, InvalidToken::quote($image)));
            }

            if (isset($seen[$image])) {
                throw InvalidToken::because(\sprintf('Template %s draws image %s twice.', InvalidToken::quote($name), InvalidToken::quote($image)));
            }

            $seen[$image] = $image;
        }
    }

    /**
     * The side of a token made from this template, in pixels, on a map of squares of this many pixels.
     *
     * @throws InvalidToken when a square is not 16 to 512 pixels
     */
    public function side(int $pixelsPerSquare): int
    {
        if ($pixelsPerSquare < self::MIN_PIXELS_PER_SQUARE || $pixelsPerSquare > self::MAX_PIXELS_PER_SQUARE) {
            throw InvalidToken::because(\sprintf('A square of the map is %d to %d pixels, not %d.', self::MIN_PIXELS_PER_SQUARE, self::MAX_PIXELS_PER_SQUARE, $pixelsPerSquare));
        }

        return $this->squares * $pixelsPerSquare;
    }

    /**
     * One image of the set, drawn by the randomizer given, or null when the template has no set and the art comes with
     * each token.
     */
    public function pick(Randomizer $randomizer): ?string
    {
        if ([] === $this->images) {
            return null;
        }

        return $this->images[$randomizer->getInt(0, \count($this->images) - 1)];
    }

    /**
     * The layout of a token made from this template, on a map of squares of this many pixels.
     *
     * @throws InvalidToken when a square is not 16 to 512 pixels
     */
    public function layout(int $pixelsPerSquare): Layout
    {
        $side = $this->side($pixelsPerSquare);

        return Layout::of($side, $this->shape, $this->ring?->width($side) ?? 0);
    }
}
