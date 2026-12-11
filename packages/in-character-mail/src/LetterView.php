<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail;

/**
 * A letter as one member reads it. Its writer sees the plain text and the day it was due, never whether it was held or
 * lost; a recipient sees the text in cipher until they solve it, and a seal broken on the way.
 */
final readonly class LetterView
{
    /**
     * @param list<string> $recipients
     * @param list<string> $npcRecipients
     * @param string       $body          the plain text, or the text in cipher when $enciphered
     * @param string|null  $cipher        the name of the game cipher the letter is written in
     * @param int          $arrivesOn     the day it arrived, or the day it was due for its writer
     * @param bool         $read          whether this member has opened it; always true for its writer
     */
    public function __construct(
        public string $id,
        public string $campaign,
        public string $signature,
        public ?string $character,
        public array $recipients,
        public array $npcRecipients,
        public string $subject,
        public string $body,
        public ?string $cipher,
        public bool $enciphered,
        public bool $sealed,
        public bool $sealBroken,
        public int $writtenOn,
        public int $arrivesOn,
        public ?string $inReplyTo,
        public bool $read,
    ) {
    }
}
