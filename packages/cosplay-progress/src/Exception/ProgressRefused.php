<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress\Exception;

use DomainException;

/**
 * A change the project or the stash does not take now: a finished project changed, a step moved to a status it cannot
 * reach, an identifier given twice, an expense without a budget, or more material taken than the stash holds.
 */
final class ProgressRefused extends DomainException implements CosplayProgressExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
