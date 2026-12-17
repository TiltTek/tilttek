<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Domain;

/**
 * What a count measures; its value is the column the stores keep.
 */
enum TallyKind: string
{
    /** A quest step started, succeeded or failed: the quest, the step and the outcome. */
    case QuestStep = 'quest_step';

    /** A badge unlocked: the badge. */
    case Badge = 'badge';

    /** A level reached on a progression track: the track and the level. */
    case Level = 'level';

    /** Dice rolled: the type of die, such as `d20`. */
    case Die = 'die';
}
