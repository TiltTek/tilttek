<?php

declare(strict_types=1);

namespace Tilttek\Polyglot;

/**
 * What one character gets of a message: the text to send them, and how they got it.
 */
final readonly class Comprehension
{
    /**
     * @param string   $text        safe to send this character: the words they do not get are obscured
     * @param Language $language    the language of the version read: the message's, or that of a translation
     * @param int      $proficiency the character's proficiency in that version, 0 to 100
     */
    public function __construct(
        public Understanding $understanding,
        public string $text,
        public Language $language,
        public int $proficiency,
        public bool $translated,
    ) {
    }
}
