<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Exception;

use RuntimeException;

/**
 * No table has the identifier, or the table has no such member.
 */
final class PresenceNotFound extends RuntimeException implements PresenceException
{
    public static function table(string $id): self
    {
        return new self(\sprintf('No table has the identifier %s.', $id));
    }

    public static function member(string $table, string $id): self
    {
        return new self(\sprintf('The table %s has no member %s.', $table, $id));
    }
}
