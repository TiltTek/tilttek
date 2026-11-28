<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Exception;

use RuntimeException;

/**
 * The table changed since it was read, or a new one has the identifier of a kept one: the change is not kept, and is
 * made again on what is read anew.
 */
final class SpotlightConflict extends RuntimeException implements SpotlightException
{
    public static function changed(string $id): self
    {
        return new self(\sprintf('The table %s changed since it was read.', $id));
    }
}
