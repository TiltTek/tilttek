<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Cipher;

use Tilttek\PuzzleBuilder\Exception\InvalidCipher;

/**
 * A cipher of the game world that players solve by hand. Its `name()` and `encipher()` have the shape of the
 * `GameCipherInterface` of tilttek/in-character-mail, so that a letter of the campaign can be written in it.
 *
 * None of them keeps a secret from anyone who knows the cipher: they make a puzzle, never protect data.
 */
interface GameCipher
{
    /** Its name, in the shape of an identifier: `caesar`, `vigenere`, `pigpen`. */
    public function name(): string;

    /**
     * The text the players see. The same text and key always give the same result.
     *
     * @throws InvalidCipher when the text or the key is refused
     */
    public function encipher(string $plainText, string $key): string;

    /**
     * The text that was enciphered with this key, its accents dropped.
     *
     * @throws InvalidCipher when the text or the key is refused
     */
    public function decipher(string $cipherText, string $key): string;
}
