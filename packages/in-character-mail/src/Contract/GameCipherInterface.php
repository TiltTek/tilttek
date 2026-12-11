<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail\Contract;

/**
 * A cipher of the game world — a Caesar shift, a Vigenère square, a pigpen — that a character writes a letter in, and
 * that its recipient must solve to read it.
 */
interface GameCipherInterface
{
    /** The name a letter refers to it by, in the shape of an identifier. */
    public function name(): string;

    /**
     * The text the recipient sees until they solve it. The same text and key always give the same result.
     */
    public function encipher(string $plainText, string $key): string;
}
