<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Event;

use Tilttek\PlayerKnowledge\Means;

/**
 * A secret was revealed to knowers who did not know it yet, each by its key — "character:wren", "player:*".
 */
final readonly class SecretRevealed implements KnowledgeEventInterface
{
    /**
     * @param non-empty-list<string> $knowers by key, in the order they were given
     */
    public function __construct(public string $secret, public string $campaign, public array $knowers, public Means $means)
    {
    }
}
