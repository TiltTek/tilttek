<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Exception;

use RuntimeException;

/**
 * What is kept changed since it was read — a secret saved at another version, a revelation already kept by another
 * request —: nothing is kept, and the call is made again on what is read anew.
 */
final class KnowledgeConflict extends RuntimeException implements PlayerKnowledgeExceptionInterface
{
    public static function secret(string $id): self
    {
        return new self(\sprintf('The secret %s changed since it was read.', $id));
    }

    public static function revelation(string $secret, string $knower): self
    {
        return new self(\sprintf('The secret %s is already revealed to %s.', $secret, $knower));
    }
}
