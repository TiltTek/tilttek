<?php

declare(strict_types=1);

namespace Tilttek\Travel\Exception;

use DomainException;

/**
 * A route crosses a terrain its transport cannot cross, such as a wagon in the mountains or a boat on a road.
 */
final class ImpassableTerrain extends DomainException implements TravelExceptionInterface
{
    public static function for(string $transport, string $terrain): self
    {
        return new self(\sprintf('The transport "%s" cannot cross the terrain "%s".', $transport, $terrain));
    }
}
