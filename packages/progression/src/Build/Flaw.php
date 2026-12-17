<?php

declare(strict_types=1);

namespace Tilttek\Progression\Build;

/**
 * Why a draft does not hold together.
 */
enum Flaw: string
{
    /** The catalog declares no such purchase. */
    case Unknown = 'unknown';

    /** More ranks than the purchase has. */
    case TooManyRanks = 'too-many-ranks';

    /** A purchase held without one it requires. */
    case Unmet = 'unmet';

    /** Fewer ranks than the applied build holds, in a game that does not refund. */
    case Refund = 'refund';

    /** The build costs more than the experience it spends. */
    case OverBudget = 'over-budget';
}
