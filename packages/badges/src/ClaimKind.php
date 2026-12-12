<?php

declare(strict_types=1);

namespace Tilttek\Badges;

/**
 * Who asks for the badge: the member for themselves, with a justification, or a peer who nominates them, with a note.
 */
enum ClaimKind: string
{
    case Request = 'request';

    case Nomination = 'nomination';
}
