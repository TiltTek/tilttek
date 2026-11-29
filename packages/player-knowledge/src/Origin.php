<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge;

use Tilttek\PlayerKnowledge\Exception\InvalidKnowledge;
use Tilttek\PlayerKnowledge\Internal\Identifier;

/**
 * Where the text of a secret lives, which the application reads to show it: a block of a campaign wiki, a secret of a
 * session's preparation, a handout, a clue. The library keeps the reference, never the text.
 */
final readonly class Origin
{
    /**
     * @param string $kind      what holds the text, such as "wiki-block", "session-secret" or "handout"
     * @param string $reference its identifier there
     *
     * @throws InvalidKnowledge when the kind or the reference is not an identifier
     */
    public function __construct(public string $kind, public string $reference)
    {
        Identifier::check($kind, 'the kind of an origin');
        Identifier::check($reference, 'the reference of an origin');
    }

    public function equals(?self $other): bool
    {
        return $other instanceof self && $this->kind === $other->kind && $this->reference === $other->reference;
    }
}
