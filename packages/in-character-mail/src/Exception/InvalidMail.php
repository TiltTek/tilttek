<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: an identifier out of its shape, a text too long or blank, a day or a count out of its
 * range, a letter that does not hold together, an unknown cipher, a campaign past its limits.
 */
final class InvalidMail extends InvalidArgumentException implements MailExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
