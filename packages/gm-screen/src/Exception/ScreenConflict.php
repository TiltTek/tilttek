<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Exception;

use RuntimeException;

/**
 * The screen changed since it was read, or a new one has the identifier of a kept one: the change is not kept, and is
 * made again on what is read anew.
 */
final class ScreenConflict extends RuntimeException implements GmScreenException
{
    public static function changed(string $id): self
    {
        return new self(\sprintf('The screen %s changed since it was read.', $id));
    }
}
