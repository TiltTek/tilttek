<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Exception;

use RuntimeException;

/**
 * No homebrew has the identifier, the homebrew has no release of the number, or the table does not follow the homebrew.
 */
final class HomebrewNotFound extends RuntimeException implements HomebrewException
{
    public static function homebrew(string $id): self
    {
        return new self(\sprintf('No homebrew has the identifier %s.', $id));
    }

    public static function release(string $id, int $number): self
    {
        return new self(\sprintf('The homebrew %s has no release %d.', $id, $number));
    }

    public static function subscription(string $table, string $homebrew): self
    {
        return new self(\sprintf('The table %s does not follow the homebrew %s.', $table, $homebrew));
    }
}
