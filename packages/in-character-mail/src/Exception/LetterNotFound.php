<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail\Exception;

use DomainException;

/**
 * No letter has the identifier.
 */
final class LetterNotFound extends DomainException implements MailExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No letter "%s".', $id));
    }
}
