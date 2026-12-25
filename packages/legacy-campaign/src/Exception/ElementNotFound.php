<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Exception;

use DomainException;

/**
 * No element has the identifier.
 */
final class ElementNotFound extends DomainException implements LegacyCampaignExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No element "%s".', $id));
    }
}
