<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement;

/**
 * What a change of an ending changed, as `Event\EndingChanged` tells it.
 */
enum Change: string
{
    case Cause = 'cause';
    case Epitaph = 'epitaph';
    case Visibility = 'visibility';
}
