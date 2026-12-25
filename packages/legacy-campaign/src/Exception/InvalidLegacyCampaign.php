<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: an identifier out of its shape, a text too long or blank, too many elements, a
 * condition too deep or too wide, a change dated before the last one, a campaign past its limits, an export that is out
 * of shape or that its campaign could not have written.
 */
final class InvalidLegacyCampaign extends InvalidArgumentException implements LegacyCampaignExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
