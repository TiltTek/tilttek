<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Exception;

use RuntimeException;

/**
 * The table changed since it was read, or a new one has the identifier of a kept one: the change is not kept, and is
 * made again on what is read anew. A heartbeat refused so is simply sent again at the next beat.
 */
final class PresenceConflict extends RuntimeException implements PresenceException
{
    public static function changed(string $id): self
    {
        return new self(\sprintf('The table %s changed since it was read.', $id));
    }
}
