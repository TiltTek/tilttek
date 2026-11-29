<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Event;

/**
 * The revelation of a secret to a knower, by its key, was taken back: made by mistake, or undone by the game master.
 */
final readonly class RevelationRetracted implements KnowledgeEventInterface
{
    public function __construct(public string $secret, public string $campaign, public string $knower)
    {
    }
}
