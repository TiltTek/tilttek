<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress\Exception;

use OutOfBoundsException;

/**
 * A step or a material asked by an identifier the project or the stash does not hold.
 */
final class UnknownItem extends OutOfBoundsException implements CosplayProgressExceptionInterface
{
    public static function step(string $project, string $id): self
    {
        return new self(\sprintf('Project "%s" holds no step "%s".', $project, $id));
    }

    public static function material(string $owner, string $id): self
    {
        return new self(\sprintf('The stash of "%s" holds no material "%s".', $owner, $id));
    }
}
