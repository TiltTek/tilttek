<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Exception;

use InvalidArgumentException;

/**
 * A value of a secret, of a revelation or of a call is out of its shape or its bounds.
 */
final class InvalidKnowledge extends InvalidArgumentException implements PlayerKnowledgeExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
