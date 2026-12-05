<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

/**
 * Where a craft stands: under way, finished with its items given, or interrupted with its ingredients lost.
 */
enum JobState: string
{
    case Running = 'running';
    case Finished = 'finished';
    case Interrupted = 'interrupted';
}
