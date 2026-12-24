<?php

declare(strict_types=1);

namespace Tilttek\GmTips\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: an identifier or a tag out of its shape, a blank or overlong text, a source link that
 * is not HTTP, a situation without a tag, a limit out of its bounds.
 */
final class InvalidTip extends InvalidArgumentException implements GmTipsExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
