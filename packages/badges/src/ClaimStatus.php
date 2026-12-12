<?php

declare(strict_types=1);

namespace Tilttek\Badges;

enum ClaimStatus: string
{
    case Pending = 'pending';

    case Approved = 'approved';

    case Refused = 'refused';
}
