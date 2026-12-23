<?php

declare(strict_types=1);

namespace Tilttek\Polyglot;

/**
 * How a message reaches its audience: heard, it asks to understand the language; written, to know its script and read
 * the language.
 */
enum Medium: string
{
    case Speech = 'speech';
    case Writing = 'writing';
}
