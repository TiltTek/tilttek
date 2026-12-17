<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Cipher;

use Tilttek\PuzzleBuilder\Exception\InvalidCipher;

/**
 * Each letter replaced by the outline of its cell in four grids: `A` to `I` in a tic-tac-toe grid, `J` to `R` in a
 * second one with a dot, `S` to `V` in an X, `W` to `Z` in a second X with a dot.
 *
 * A keyword fills the grids with its letters first, each once, then with the rest of the alphabet: with `TILT`, `T` is
 * the top left cell. An empty key keeps the alphabet in order. The case is lost; every other character is kept.
 */
final readonly class Pigpen implements GameCipher
{
    private const array SHAPES = [
        PigpenShape::TopLeft, PigpenShape::Top, PigpenShape::TopRight,
        PigpenShape::Left, PigpenShape::Centre, PigpenShape::Right,
        PigpenShape::BottomLeft, PigpenShape::Bottom, PigpenShape::BottomRight,
    ];

    private const array WEDGES = [
        PigpenShape::WedgeTop, PigpenShape::WedgeLeft, PigpenShape::WedgeRight, PigpenShape::WedgeBottom,
    ];

    public function name(): string
    {
        return 'pigpen';
    }

    /**
     * @param string $key a keyword of 100 letters at most, or nothing for the grids in alphabetical order
     */
    public function encipher(string $plainText, string $key): string
    {
        $text = '';

        foreach ($this->glyphs($plainText, $key) as $glyph) {
            $text .= $glyph instanceof PigpenGlyph ? $glyph->text() : $glyph;
        }

        return $text;
    }

    /**
     * The letters of the glyphs, in capitals; any other character is kept.
     */
    public function decipher(string $cipherText, string $key): string
    {
        $letters = array_flip(array_map(static fn (PigpenGlyph $glyph): string => $glyph->text(), $this->grids($key)));
        Alphabet::characters($cipherText);
        $text = '';

        // Split into whole glyphs first: dropping the accents of the text would take the dots with them.
        preg_match_all('/\X/u', $cipherText, $clusters);

        foreach ($clusters[0] as $cluster) {
            $text .= isset($letters[$cluster]) ? Alphabet::letter($letters[$cluster], 'A') : implode('', Alphabet::characters($cluster));
        }

        return $text;
    }

    /**
     * Each character of a text as its glyph, for an application that draws them; any other character kept as text.
     *
     * @return list<PigpenGlyph|string>
     *
     * @throws InvalidCipher when the text or the key is refused
     */
    public function glyphs(string $plainText, string $key): array
    {
        $grids = $this->grids($key);
        $glyphs = [];

        foreach (Alphabet::characters($plainText) as $character) {
            $index = Alphabet::index($character);
            $glyphs[] = null === $index ? $character : $grids[$index];
        }

        return $glyphs;
    }

    /**
     * The glyph of each letter, `A` first.
     *
     * @return array<int, PigpenGlyph>
     */
    private function grids(string $key): array
    {
        $order = array_values(array_unique([...Alphabet::key($key), ...range(0, 25)]));
        $glyphs = [];

        foreach ($order as $cell => $letter) {
            $glyphs[$letter] = match (true) {
                $cell < 9 => new PigpenGlyph(self::SHAPES[$cell], false),
                $cell < 18 => new PigpenGlyph(self::SHAPES[$cell - 9], true),
                $cell < 22 => new PigpenGlyph(self::WEDGES[$cell - 18], false),
                default => new PigpenGlyph(self::WEDGES[$cell - 22], true),
            };
        }

        return $glyphs;
    }
}
