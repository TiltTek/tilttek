<?php

declare(strict_types=1);

namespace Tilttek\Journal;

/**
 * What a block holds, for its rendering: the library reads every kind the same way.
 */
enum BlockKind: string
{
    /** Text written by its author. */
    case Text = 'text';

    /** A roll of the dice and its result, as the application wrote them down. */
    case Roll = 'roll';

    /** A question asked to an oracle and its answer. */
    case Oracle = 'oracle';

    /** A writing prompt the entry answers. */
    case Prompt = 'prompt';

    /** Something that happened in the session: a card drawn, a quest taken, loot found, a note. */
    case Event = 'event';
}
