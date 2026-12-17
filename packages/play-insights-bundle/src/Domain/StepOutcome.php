<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Domain;

/**
 * The three states of a quest step that are counted, as GameAnalytics counts a progression: started, succeeded, failed.
 */
enum StepOutcome: string
{
    case Started = 'started';

    case Succeeded = 'succeeded';

    case Failed = 'failed';
}
