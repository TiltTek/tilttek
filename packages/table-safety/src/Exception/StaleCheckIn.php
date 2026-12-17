<?php

declare(strict_types=1);

namespace Tilttek\TableSafety\Exception;

use DomainException;

/**
 * An answer to a check-in that is no longer the table's last one, or to none: the game master asked again, or never
 * asked, since the answer's form was shown.
 */
final class StaleCheckIn extends DomainException implements TableSafetyException
{
    public static function answered(?string $checkIn): self
    {
        return new self(null === $checkIn ? 'An answer names the check-in it answers.' : 'The check-in answered is over: answer the last one.');
    }
}
