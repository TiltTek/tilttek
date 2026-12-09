<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest\Exception;

use DomainException;

/**
 * An entry the contest does not take now: registration closed, an entry already registered, or a contestant already
 * in as many entries as the contest allows.
 */
final class RegistrationRefused extends DomainException implements CosplayContestExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
