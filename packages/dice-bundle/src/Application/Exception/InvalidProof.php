<?php

declare(strict_types=1);

namespace Tilttek\DiceBundle\Application\Exception;

use InvalidArgumentException;
use Tilttek\Dice\Exception\DiceException;

/**
 * A proof that does not read as the one its kind publishes.
 */
final class InvalidProof extends InvalidArgumentException implements DiceException
{
    public static function missing(string $field): self
    {
        return new self(\sprintf('The proof holds no "%s" of the expected type.', $field));
    }
}
