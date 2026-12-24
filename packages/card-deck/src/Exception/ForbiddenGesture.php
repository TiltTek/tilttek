<?php

declare(strict_types=1);

namespace Tilttek\CardDeck\Exception;

use DomainException;

/**
 * A gesture the rules of the game do not allow this player, whatever the state of the cards. The message names neither
 * the card nor the zone, which may be hidden from them; the state is left as it was.
 */
final class ForbiddenGesture extends DomainException implements CardDeckException
{
    public static function toThisPlayer(): self
    {
        return new self('This player may not play this gesture.');
    }
}
