<?php

declare(strict_types=1);

namespace Tilttek\Quests;

/**
 * What a step counts: the activities it accepts — *play three games* — their quantities, summed — *read 300
 * pages* —, or the different values they hold — *visit five places*.
 */
enum StepMeasure: string
{
    case Count = 'count';
    case Total = 'total';
    case Distinct = 'distinct';
}
