<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Exception;

use RuntimeException;

/**
 * No screen has the identifier.
 */
final class ScreenNotFound extends RuntimeException implements GmScreenException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No screen has the identifier %s.', $id));
    }
}
