<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail\Tests\Unit;

use Override;
use Tilttek\InCharacterMail\Contract\GameCipherInterface;

/**
 * ROT13, then one "~" per byte of the key: enough to tell a text in cipher from its plain text, and to see the key used.
 */
final readonly class ShiftCipher implements GameCipherInterface
{
    public function __construct(private string $name = 'caesar')
    {
    }

    #[Override]
    public function name(): string
    {
        return $this->name;
    }

    #[Override]
    public function encipher(string $plainText, string $key): string
    {
        return str_rot13($plainText).str_repeat('~', \strlen($key));
    }
}
