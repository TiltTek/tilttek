<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Event;

/**
 * The title or the origin of a secret changed: never its value.
 */
final readonly class SecretChanged implements KnowledgeEventInterface
{
    public function __construct(public string $secret, public string $campaign)
    {
    }
}
