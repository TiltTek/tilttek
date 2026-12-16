<?php

declare(strict_types=1);

namespace Tilttek\Journal;

use Tilttek\Journal\Internal\Identifier;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;

/**
 * Who reads a journal: a person, and the snapshot of what that person knows of the campaign. A snapshot that knows
 * everything is the game master's; the journal read is the campaign of the snapshot.
 */
final readonly class Reader
{
    /**
     * @param string $person the person reading, compared with the author of each entry
     *
     * @throws Exception\InvalidJournal when the person is not an identifier
     */
    public function __construct(public string $person, public KnowledgeSnapshot $knowledge)
    {
        Identifier::check($person, 'a reader');
    }

    /** The journal the reader reads: the campaign of the snapshot. */
    public function journal(): string
    {
        return $this->knowledge->campaign;
    }

    public function isGameMaster(): bool
    {
        return $this->knowledge->everything;
    }

    /**
     * Whether the reader is in the audience of something the author wrote.
     *
     * @param string|null $author null when no one is known to have written it: only the game master is then in the
     *                            game master's audience, and no one in the author's
     */
    public function isIn(Audience $audience, ?string $author): bool
    {
        return match ($audience) {
            Audience::Everyone => true,
            Audience::GameMaster => $this->knowledge->everything || $this->person === $author,
            Audience::Author => $this->person === $author,
        };
    }

    /** Whether the reader knows the secret; true when there is none. */
    public function knows(?string $secret): bool
    {
        return null === $secret || $this->knowledge->knows($secret);
    }
}
