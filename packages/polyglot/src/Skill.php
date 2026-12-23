<?php

declare(strict_types=1);

namespace Tilttek\Polyglot;

/**
 * What a character does with a language, each measured on its own: a character may understand a language they cannot
 * speak, or speak one they cannot read.
 */
enum Skill: string
{
    case Speak = 'speak';
    case Understand = 'understand';
    case Read = 'read';
    case Write = 'write';
}
