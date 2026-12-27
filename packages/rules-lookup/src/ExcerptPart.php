<?php

declare(strict_types=1);

namespace Tilttek\RulesLookup;

/**
 * A piece of an excerpt, marked when it is a word found. Its text is plain, never HTML: a page escapes it.
 */
final readonly class ExcerptPart
{
    public function __construct(public string $text, public bool $marked = false)
    {
    }
}
