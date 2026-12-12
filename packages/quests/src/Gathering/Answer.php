<?php

declare(strict_types=1);

namespace Tilttek\Quests\Gathering;

/**
 * An invitee's answer to a team quest that starts together.
 */
enum Answer: string
{
    case Accepted = 'accepted';
    case Declined = 'declined';
}
