<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Event;

/**
 * Every revelation to a knower, by its key, was erased in every campaign: a member who left, a character erased.
 */
final readonly class KnowerForgotten implements KnowledgeEventInterface
{
    public function __construct(public string $knower, public int $revelations)
    {
    }
}
