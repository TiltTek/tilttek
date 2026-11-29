<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Event;

/**
 * A secret was recorded in its campaign, revealed to nobody yet.
 */
final readonly class SecretRecorded implements KnowledgeEventInterface
{
    public function __construct(public string $secret, public string $campaign)
    {
    }
}
