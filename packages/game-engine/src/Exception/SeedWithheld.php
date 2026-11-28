<?php

declare(strict_types=1);

namespace Tilttek\GameEngine\Exception;

use DomainException;

/**
 * The log of a finished table asked to be shown while its seed is withheld: other tables share the seed, and it would
 * tell their draws.
 */
final class SeedWithheld extends DomainException implements GameEngineException
{
    public static function table(string $gameId): self
    {
        return new self(\sprintf('The seed of the table "%s" is shared with tables that may still be played: its log stays secret for now.', $gameId));
    }
}
