<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Exception;

use RuntimeException;

/**
 * No secret has the identifier.
 */
final class SecretNotFound extends RuntimeException implements PlayerKnowledgeExceptionInterface
{
    public static function secret(string $id): self
    {
        return new self(\sprintf('No secret has the identifier %s.', $id));
    }
}
