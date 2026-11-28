<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Exception;

use RuntimeException;

/**
 * The homebrew or the subscription changed since it was read: the change is not kept, and is made again on what is
 * read anew.
 */
final class HomebrewConflict extends RuntimeException implements HomebrewException
{
    public static function homebrew(string $id): self
    {
        return new self(\sprintf('The homebrew %s changed since it was read.', $id));
    }

    public static function subscription(string $table, string $homebrew): self
    {
        return new self(\sprintf('The subscription of the table %s to the homebrew %s changed since it was read.', $table, $homebrew));
    }
}
