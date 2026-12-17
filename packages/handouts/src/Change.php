<?php

declare(strict_types=1);

namespace Tilttek\Handouts;

/**
 * What happened to a handout, to whom it is revealed, or to what a player has seen of it.
 */
enum Change: string
{
    case Created = 'created';

    case Edited = 'edited';

    case Removed = 'removed';

    case Revealed = 'revealed';

    case Concealed = 'concealed';

    case Staged = 'staged';

    /** A staged reveal withdrawn by `Handouts::unstage()`. */
    case Unstaged = 'unstaged';

    /** A staged reveal withdrawn on its release, the handout revealed to as many audiences as the limit allows. */
    case Withdrawn = 'withdrawn';

    case Seen = 'seen';

    case Forgotten = 'forgotten';
}
