<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

/**
 * Where an element stands: still in its box, in play, or gone for good.
 */
enum ElementStatus: string
{
    case Locked = 'locked';
    case Unlocked = 'unlocked';
    case Destroyed = 'destroyed';
}
