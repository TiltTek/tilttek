<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Exception;

use DomainException;

/**
 * No envelope has the identifier.
 */
final class EnvelopeNotFound extends DomainException implements LegacyCampaignExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No envelope "%s".', $id));
    }
}
