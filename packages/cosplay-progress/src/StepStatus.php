<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress;

/**
 * Where a step stands: planned, in progress, or done.
 */
enum StepStatus: string
{
    case Planned = 'planned';
    case InProgress = 'in-progress';
    case Done = 'done';
}
