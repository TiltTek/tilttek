<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Domain\Exception;

use InvalidArgumentException;

final class InvalidTally extends InvalidArgumentException
{
    public static function because(string $reason): self
    {
        return new self(\sprintf('Invalid play count: %s.', $reason));
    }
}
