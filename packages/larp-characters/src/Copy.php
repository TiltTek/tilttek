<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * Which copy of the sheets a batch prints.
 */
enum Copy: string
{
    /** The sheets handed to the players: the fields of `Visibility::Player` only. */
    case Player = 'player';

    /** The sheets the organisers keep: every field. */
    case Team = 'team';

    public function shows(Field $field): bool
    {
        return self::Team === $this || Visibility::Player === $field->visibility;
    }
}
