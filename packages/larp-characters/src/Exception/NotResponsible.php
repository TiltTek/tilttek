<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Exception;

use RuntimeException;
use Tilttek\LarpCharacters\Responsibility;
use Tilttek\LarpCharacters\Text;

/**
 * A care roster asked by a member who does not hold its responsibility for the game.
 */
final class NotResponsible extends RuntimeException implements LarpCharactersExceptionInterface
{
    public static function for(string $reader, Responsibility $responsibility, string $game): self
    {
        return new self(\sprintf('"%s" does not answer for %s at "%s": the care roster is not drawn.', Text::shown($reader), $responsibility->value, $game));
    }
}
