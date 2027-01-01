<?php

declare(strict_types=1);

namespace Tilttek\Pbp\Exception;

use DomainException;
use Tilttek\Pbp\Turn;

/**
 * The turn is no longer the one the game master saw when they asked to pass it: no turn is passed, and `$turn` says who
 * plays now.
 */
final class TurnChanged extends DomainException implements PbpExceptionInterface
{
    public function __construct(
        string $message,
        public readonly Turn $turn,
    ) {
        parent::__construct($message);
    }

    public static function to(string $scene, Turn $turn): self
    {
        return new self(\sprintf('The turn changed in the scene "%s": it is now the turn of "%s". No turn is passed.', $scene, $turn->member), $turn);
    }
}
