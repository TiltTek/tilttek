<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Cipher;

use Tilttek\PuzzleBuilder\Exception\InvalidCipher;

/**
 * Every letter moved the same number of places along the alphabet: with the key `3`, or `D`, `Attack!` becomes
 * `Dwwdfn!`. The case and every character other than the letters A to Z are kept; accents are dropped.
 */
final readonly class Caesar implements GameCipher
{
    public function name(): string
    {
        return 'caesar';
    }

    /**
     * @param string $key the shift, `-25` to `25`, or the letter `A` is moved to
     */
    public function encipher(string $plainText, string $key): string
    {
        return Alphabet::turn($plainText, [$this->shift($key)]);
    }

    public function decipher(string $cipherText, string $key): string
    {
        return Alphabet::turn($cipherText, [-$this->shift($key)]);
    }

    private function shift(string $key): int
    {
        if (1 === preg_match('/^-?(?:0?\d|1\d|2[0-5])$/D', $key)) {
            return (int) $key;
        }

        $letter = Alphabet::index($key);

        return $letter ?? throw InvalidCipher::because('A Caesar key is a shift from -25 to 25, or one letter.');
    }
}
