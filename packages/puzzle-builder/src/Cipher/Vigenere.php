<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Cipher;

use Tilttek\PuzzleBuilder\Exception\InvalidCipher;

/**
 * Each letter moved by the next letter of a keyword, `A` by none, `B` by one: with `LEMON`, `Attack at dawn` becomes
 * `Lxfopv ef rnhr`. The keyword moves on only at a letter; the case and every other character are kept, accents
 * dropped, in the text and in the keyword.
 */
final readonly class Vigenere implements GameCipher
{
    public function name(): string
    {
        return 'vigenere';
    }

    /**
     * @param string $key a keyword of 1 to 100 letters
     */
    public function encipher(string $plainText, string $key): string
    {
        return Alphabet::turn($plainText, $this->shifts($key));
    }

    public function decipher(string $cipherText, string $key): string
    {
        return Alphabet::turn($cipherText, array_map(static fn (int $shift): int => -$shift, $this->shifts($key)));
    }

    /**
     * @return non-empty-list<int>
     */
    private function shifts(string $key): array
    {
        $shifts = Alphabet::key($key);

        if ([] === $shifts) {
            throw InvalidCipher::because('A Vigenère key holds 1 letter at least.');
        }

        return $shifts;
    }
}
