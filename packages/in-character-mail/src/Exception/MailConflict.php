<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail\Exception;

use DomainException;

/**
 * A change the campaign cannot take in its current state: an identifier already taken, a member who is not a
 * correspondent, a letter already delivered, lost or not intercepted, a day that goes back, or a campaign or a letter
 * another writer saved first.
 */
final class MailConflict extends DomainException implements MailExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
