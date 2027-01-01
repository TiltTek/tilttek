<?php

declare(strict_types=1);

namespace Tilttek\Badges\Exception;

use RuntimeException;

/**
 * A request or a nomination the queue does not take: the badge is not claimed that way, the member already holds it or
 * waits for a decision on it, a nomination after a refusal, or the nominator or the badge has as many pending
 * nominations as allowed. Also a decision by the candidate or the nominator, which another person takes.
 */
final class ClaimRefused extends RuntimeException implements BadgesException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
