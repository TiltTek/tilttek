<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail\Exception;

use DomainException;

/**
 * No letter has the identifier, or none the member may see: one refusal for both, so that it never tells a letter
 * exists.
 */
final class LetterNotFound extends DomainException implements MailExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No letter "%s".', $id));
    }
}
