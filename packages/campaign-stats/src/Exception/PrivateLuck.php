<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats\Exception;

use DomainException;

/**
 * A player's luck with the dice was asked by someone else: it stays visible to that player alone, so it never becomes
 * a figure the table mocks.
 */
final class PrivateLuck extends DomainException implements CampaignStatsExceptionInterface
{
    public static function of(string $player): self
    {
        return new self(\sprintf('The luck of the player "%s" is visible to that player alone.', $player));
    }
}
