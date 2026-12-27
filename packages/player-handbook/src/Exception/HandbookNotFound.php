<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook\Exception;

use DomainException;

/**
 * The campaign has published no handbook yet, no edition has the number, or the player reads no section with the key.
 */
final class HandbookNotFound extends DomainException implements PlayerHandbookExceptionInterface
{
    public static function forCampaign(string $campaign): self
    {
        return new self(\sprintf('The campaign "%s" has no handbook yet.', $campaign));
    }

    public static function forEdition(string $campaign, int $number): self
    {
        return new self(\sprintf('The handbook of the campaign "%s" has no edition %d.', $campaign, $number));
    }

    /** One message for a section that does not exist and for one the player may not read. */
    public static function forSection(string $campaign): self
    {
        return new self(\sprintf('The handbook of the campaign "%s" has no such section for this player.', $campaign));
    }
}
