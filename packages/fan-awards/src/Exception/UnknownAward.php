<?php

declare(strict_types=1);

namespace Tilttek\FanAwards\Exception;

use OutOfBoundsException;

/**
 * No edition holds this key, the edition holds no category of this key, or the category no nominee.
 */
final class UnknownAward extends OutOfBoundsException implements FanAwardsException
{
    public static function edition(string $key): self
    {
        return new self(\sprintf('No edition is known as "%s".', $key));
    }

    public static function category(string $edition, string $key): self
    {
        return new self(\sprintf('The edition "%s" holds no category "%s".', $edition, $key));
    }

    public static function nominee(string $category, string $key): self
    {
        return new self(\sprintf('The category "%s" holds no nominee "%s".', $category, $key));
    }
}
