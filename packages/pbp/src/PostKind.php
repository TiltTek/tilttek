<?php

declare(strict_types=1);

namespace Tilttek\Pbp;

/**
 * What a post is: words of a character, a table talk out of character, a gesture of a character, or a whisper only its
 * recipients and the game master read.
 */
enum PostKind: string
{
    case InCharacter = 'in-character';
    case OutOfCharacter = 'out-of-character';
    case Emote = 'emote';
    case Whisper = 'whisper';

    /** Whether the post speaks or acts as a character, and so carries the character's name. */
    public function isInCharacter(): bool
    {
        return self::InCharacter === $this || self::Emote === $this;
    }
}
