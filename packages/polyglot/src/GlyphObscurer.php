<?php

declare(strict_types=1);

namespace Tilttek\Polyglot;

use Tilttek\Polyglot\Exception\InvalidLanguage;

/**
 * Each character of a word replaced by the same glyph: the reader sees how long the words are, never their letters.
 */
final readonly class GlyphObscurer implements Obscurer
{
    public function __construct(private string $glyph = '•')
    {
        if (!mb_check_encoding($glyph, 'UTF-8') || 1 !== mb_strlen($glyph, 'UTF-8')) {
            throw InvalidLanguage::because('The glyph of an obscured word is one UTF-8 character.');
        }
    }

    public function obscure(string $word, Message $message): string
    {
        return str_repeat($this->glyph, mb_strlen($word, 'UTF-8'));
    }
}
