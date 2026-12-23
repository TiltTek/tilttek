<?php

declare(strict_types=1);

namespace Tilttek\GmTips\Exception;

use OutOfBoundsException;

/**
 * A tip asked by an identifier the book does not hold.
 */
final class UnknownTip extends OutOfBoundsException implements GmTipsExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('The book holds no tip "%s".', $id));
    }
}
