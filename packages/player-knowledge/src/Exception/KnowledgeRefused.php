<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Exception;

use DomainException;

/**
 * The call is well formed but not allowed as things are: a campaign full of secrets, a secret shared by a character who
 * does not know it, a revelation retracted that was never made.
 */
final class KnowledgeRefused extends DomainException implements PlayerKnowledgeExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
