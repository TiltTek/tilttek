<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * Who reads a LARP résumé besides its owner, as the owner consented.
 */
enum Sharing: string
{
    /** Nobody: the default, until the owner consents to more. */
    case Nobody = 'nobody';

    /** The teams of the games the owner named, such as those of a game they apply to. */
    case Organisers = 'organisers';

    /** Anybody, such as the visitors of a public profile through phil/profiles-bundle. */
    case Everyone = 'everyone';
}
