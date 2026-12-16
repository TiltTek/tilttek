<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail\Exception;

use DomainException;

/**
 * A member who may not do this: not the game master, not a correspondent of the campaign, the writer of an answer to a
 * letter they did not receive, or a writer who was not told that the game master reads every letter.
 */
final class NotAllowed extends DomainException implements MailExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
