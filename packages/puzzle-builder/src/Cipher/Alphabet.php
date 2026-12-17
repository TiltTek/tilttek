<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Cipher;

use Normalizer;
use Tilttek\PuzzleBuilder\Exception\InvalidCipher;

/**
 * The 26 letters the game ciphers turn, and the checks their texts and keys share.
 *
 * @internal
 */
final class Alphabet
{
    /** The longest text a cipher reads, in characters: a long letter of a campaign. */
    public const int MAX_TEXT = 20_000;

    private const string LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /** The longest key, in characters. */
    public const int MAX_KEY = 100;

    private function __construct()
    {
    }

    /**
     * The characters of a text, its accents dropped: a mark left on a letter would tell which letter it hides.
     *
     * @return list<string>
     *
     * @throws InvalidCipher when the text is not UTF-8 or is longer than `$max` characters
     */
    public static function characters(string $text, int $max = self::MAX_TEXT): array
    {
        if (!mb_check_encoding($text, 'UTF-8')) {
            throw InvalidCipher::because('A cipher reads UTF-8 text.');
        }

        if (mb_strlen($text, 'UTF-8') > $max) {
            throw InvalidCipher::because(\sprintf('A cipher reads %d characters at most.', $max));
        }

        $bare = (string) preg_replace('/\p{Mn}+/u', '', (string) Normalizer::normalize($text, Normalizer::FORM_D));

        return mb_str_split((string) Normalizer::normalize($bare, Normalizer::FORM_C), 1, 'UTF-8');
    }

    /** The place of a letter in the alphabet, 0 for `A` or `a`, or null for any other character. */
    public static function index(string $character): ?int
    {
        if (1 !== preg_match('/^[A-Za-z]$/', $character)) {
            return null;
        }

        return \ord(strtoupper($character)[0]) - \ord('A');
    }

    /** The letter at a place of the alphabet, in the case of the one it replaces. */
    public static function letter(int $index, string $like): string
    {
        // A negative place counts back from `Z`, as a negative string offset does.
        $letter = self::LETTERS[$index % 26];

        return ctype_lower($like) ? strtolower($letter) : $letter;
    }

    /**
     * Each letter of a text moved along the alphabet by the shifts in turn, the next shift for the next letter; every
     * other character kept where it stands.
     *
     * @param non-empty-list<int> $shifts
     *
     * @throws InvalidCipher when the text is not UTF-8 or is too long
     */
    public static function turn(string $text, array $shifts): string
    {
        $turned = '';
        $letters = 0;

        foreach (self::characters($text) as $character) {
            $index = self::index($character);

            if (null === $index) {
                $turned .= $character;

                continue;
            }

            $turned .= self::letter($index + $shifts[$letters % \count($shifts)], $character);
            ++$letters;
        }

        return $turned;
    }

    /**
     * The letters of a key, as their places in the alphabet.
     *
     * @return list<int>
     *
     * @throws InvalidCipher when the key is longer than `MAX_KEY` or holds anything but letters
     */
    public static function key(string $key): array
    {
        $places = [];

        foreach (self::characters($key, self::MAX_KEY) as $character) {
            $places[] = self::index($character)
                ?? throw InvalidCipher::because('A key holds the letters A to Z only, accents allowed.');
        }

        return $places;
    }
}
