<?php

declare(strict_types=1);

namespace Tilttek\ScoreSheets;

/**
 * The rank that follows a tie. Those tied always share a rank; with 14, 12, 12 and 9 points, the two at 12 are second
 * and the one at 9 is fourth by competition, third by dense ranking.
 */
enum Ranking: string
{
    /** The next rank skips the places the tied filled: 1, 2, 2, 4. */
    case Competition = 'competition';

    /** The next rank follows the shared one: 1, 2, 2, 3. */
    case Dense = 'dense';
}
