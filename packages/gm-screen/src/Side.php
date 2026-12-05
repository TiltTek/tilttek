<?php

declare(strict_types=1);

namespace Tilttek\GmScreen;

/**
 * Where a placed panel goes, next to the panel it names.
 */
enum Side: string
{
    case Before = 'before';

    case After = 'after';
}
