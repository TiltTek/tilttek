<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook\Exception;

use DomainException;

/**
 * The campaign has published no handbook yet, or no edition has the number.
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
}
