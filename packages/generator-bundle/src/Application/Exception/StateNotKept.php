<?php

declare(strict_types=1);

namespace Tilttek\GeneratorBundle\Application\Exception;

use RuntimeException;

/**
 * A state its store could not keep or forget: the next draw would go on from the one before. The message leaves the key
 * out, which may name a person.
 */
final class StateNotKept extends RuntimeException
{
    public static function saving(string $generator): self
    {
        return new self(\sprintf('The state of the generator "%s" could not be kept.', $generator));
    }

    public static function forgetting(string $generator): self
    {
        return new self(\sprintf('The state of the generator "%s" could not be forgotten.', $generator));
    }
}
