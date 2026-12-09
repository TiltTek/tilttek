<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest\Exception;

use DomainException;

/**
 * A public vote the contest does not take: for an entry not on the ballot, or by a contestant for their own entry.
 */
final class VoteRefused extends DomainException implements CosplayContestExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
