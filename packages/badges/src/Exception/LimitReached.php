<?php

declare(strict_types=1);

namespace Tilttek\Badges\Exception;

use RuntimeException;

/**
 * A badge kept for its first members went to as many as its limit: no one else earns it.
 */
final class LimitReached extends RuntimeException implements BadgesException
{
    public static function badge(string $badge, int $limit): self
    {
        return new self(\sprintf('The badge "%s" went to its first %d members: no one else earns it.', $badge, $limit));
    }
}
