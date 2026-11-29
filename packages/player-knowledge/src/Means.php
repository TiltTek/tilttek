<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge;

/**
 * How a secret came to be known.
 */
enum Means: string
{
    /** The game master told it. */
    case Told = 'told';

    /** It was found in play: searched, overheard, deduced. */
    case Discovered = 'discovered';

    /** A handout gave it. */
    case Handout = 'handout';

    /** Another character who knew it told it; only CharacterKnowledge::share() records it. */
    case Shared = 'shared';
}
