<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: an identifier or a label out of its shape, a number out of its bounds, a cancelled
 * session with a length or players, a period that ends before it starts.
 */
final class InvalidCampaignStats extends InvalidArgumentException implements CampaignStatsExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
