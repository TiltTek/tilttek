<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Exception;

use RuntimeException;

/**
 * No table has the identifier, or the table has no such player.
 */
final class SpotlightNotFound extends RuntimeException implements SpotlightException
{
    public static function table(string $id): self
    {
        return new self(\sprintf('No table has the identifier %s.', $id));
    }

    public static function player(string $table, string $id): self
    {
        return new self(\sprintf('The table %s has no player %s.', $table, $id));
    }
}
