<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Exception;

use DomainException;

/**
 * The change is well formed but not allowed: by whom it is asked, or on the screen as it is kept.
 */
final class ScreenRefused extends DomainException implements GmScreenException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
