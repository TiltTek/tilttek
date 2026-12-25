<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes;

use Tilttek\PaintRecipes\Exception\InvalidRecipe;
use Tilttek\PaintRecipes\Internal\Guard;

/**
 * A paint as its maker sells it: the maker, the range and the name, typed by the member. The library ships no
 * catalogue, and never holds two paints for the same because they look alike: the colour is a swatch to show, not an
 * equivalence.
 */
final readonly class Paint
{
    public const int MAX_TEXT_BYTES = 100;

    /**
     * The maker, the range and the name, without case or surrounding spaces, Unicode included: the same paint typed
     * twice. Up to 902 bytes, since folding the case may lengthen a text; compared byte for byte.
     */
    public string $key;

    /**
     * @param string|null $colour the swatch, "#" and six hexadecimal digits
     */
    public function __construct(
        public string $maker,
        public string $range,
        public string $name,
        public ?string $colour = null,
    ) {
        Guard::text($maker, self::MAX_TEXT_BYTES, 'The maker of a paint');
        Guard::text($range, self::MAX_TEXT_BYTES, 'The range of a paint');
        Guard::text($name, self::MAX_TEXT_BYTES, 'The name of a paint');

        if (null !== $colour && 1 !== preg_match('/\A#[0-9A-Fa-f]{6}\z/', $colour)) {
            throw InvalidRecipe::because('The colour of a paint is "#" and six hexadecimal digits.');
        }

        // The unit separator never appears in a text the guard lets through, so no two triples share a key.
        $this->key = implode("\x1F", array_map(static fn (string $part): string => mb_convert_case(mb_trim($part, encoding: 'UTF-8'), \MB_CASE_FOLD, 'UTF-8'), [$maker, $range, $name]));
    }

    public function isSameAs(self $other): bool
    {
        return $this->key === $other->key;
    }
}
