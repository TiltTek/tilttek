<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement;

/**
 * Who reads an ending in the memorial of its campaign. The game master of the campaign reads them all.
 */
enum Visibility: string
{
    /** Its owner and the game master: the default, until the owner shares it. */
    case Private = 'private';

    /** The members of its campaign. */
    case Campaign = 'campaign';

    /** Anyone, those outside the campaign included. */
    case Public = 'public';
}
