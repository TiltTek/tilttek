<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Event;

/**
 * A secret was erased, with every revelation of it.
 */
final readonly class SecretRemoved implements KnowledgeEventInterface
{
    public function __construct(public string $secret, public string $campaign)
    {
    }
}
