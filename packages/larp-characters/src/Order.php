<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * The order of the sheets of a batch.
 */
enum Order: string
{
    /** The order the characters were given in: the one to use for the collation of a locale, sorted beforehand. */
    case Given = 'given';

    /** By the name of the character, ignoring case. */
    case Name = 'name';

    /** By the name of the player, ignoring case; the characters not cast last. */
    case Player = 'player';

    /** By the value of a field: a number, a text ignoring case, or a choice in the order of its options; no value last. */
    case Field = 'field';
}
