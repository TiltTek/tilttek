<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Exception;

use DomainException;

/**
 * The change is well formed but not allowed in the state of the homebrew or of the table: a release identical to the
 * latest, a publication by someone other than the author, a licence that forbids the remix, a retired homebrew, too
 * many releases, endorsements or subscriptions.
 */
final class HomebrewRefused extends DomainException implements HomebrewException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
