<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail\Exception;

use DomainException;

/**
 * No campaign has the identifier.
 */
final class CampaignNotFound extends DomainException implements MailExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No campaign "%s".', $id));
    }
}
