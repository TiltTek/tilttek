<?php

declare(strict_types=1);

namespace Tilttek\Journal;

use DateTimeImmutable;
use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Internal\Identifier;
use Tilttek\Journal\Internal\Text;

/**
 * Something that happened in a session — a roll, a card drawn, a quest taken, loot found, a note — as the application
 * sums it up for the draft of the session's summary: never published on its own.
 */
final readonly class SessionEvent
{
    /**
     * @param string      $reference what happened, as the application identifies it: the block's source
     * @param string      $text      the line the draft shows, 1 to 20 000 characters, its mentions written `[[Name]]`
     * @param string|null $secret    the secret a reader must know to see it, or null
     * @param string|null $author    who the audience is read for: the person whose roll or note it is, or null when
     *                               no one's; an event for the game master or for its author without one is assembled
     *                               by the game master alone, or by no one
     *
     * @throws InvalidJournal when an identifier or the text is out of its shape
     */
    public function __construct(
        public string $reference,
        public string $text,
        public DateTimeImmutable $occurredAt,
        public BlockKind $kind = BlockKind::Event,
        public Audience $audience = Audience::Everyone,
        public ?string $secret = null,
        public ?string $author = null,
    ) {
        Identifier::check($reference, 'what happened');
        Text::block($text);

        if (null !== $secret) {
            Identifier::check($secret, 'a secret');
        }

        if (null !== $author) {
            Identifier::check($author, 'the author of what happened');
        }
    }
}
