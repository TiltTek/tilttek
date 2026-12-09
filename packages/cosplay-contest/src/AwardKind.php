<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

/**
 * What an award is for.
 */
enum AwardKind: string
{
    /** The best score of the jury, every division together. */
    case BestInShow = 'best-in-show';

    /** The best score of the jury in one division. */
    case DivisionWinner = 'division-winner';

    /** The second best score of the jury in one division. */
    case DivisionRunnerUp = 'division-runner-up';

    /** The most votes of the public. */
    case PeoplesChoice = 'peoples-choice';
}
