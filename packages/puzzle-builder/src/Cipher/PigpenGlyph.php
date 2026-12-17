<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Cipher;

/**
 * One letter in pigpen: the outline of its cell, and the dot of the second grid of each kind.
 */
final readonly class PigpenGlyph
{
    /** Drawn after the outline of a dotted cell, on it. */
    public const string DOT = "\u{0307}";

    public function __construct(
        public PigpenShape $shape,
        public bool $dotted,
    ) {
    }

    /** The glyph as text: its outline, followed by a combining dot when it has one. */
    public function text(): string
    {
        return $this->shape->value.($this->dotted ? self::DOT : '');
    }
}
