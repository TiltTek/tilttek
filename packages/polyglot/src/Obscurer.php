<?php

declare(strict_types=1);

namespace Tilttek\Polyglot;

/**
 * What a character sees in place of a word, or of a run of symbols, they do not get. What it returns reaches the audience: it never contains the
 * word.
 */
interface Obscurer
{
    public function obscure(string $word, Message $message): string;
}
