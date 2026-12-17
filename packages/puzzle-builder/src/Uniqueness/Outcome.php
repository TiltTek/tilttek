<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Uniqueness;

/**
 * What a search for solutions found. Only a search that ran to its end says `Unique` or `Impossible`; a second
 * solution is enough to say `Ambiguous`.
 */
enum Outcome: string
{
    case Unique = 'unique';
    case Ambiguous = 'ambiguous';
    case Impossible = 'impossible';
    case Undecided = 'undecided';
}
