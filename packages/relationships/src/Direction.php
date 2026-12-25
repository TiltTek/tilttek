<?php

declare(strict_types=1);

namespace Tilttek\Relationships;

/**
 * Whether a link is felt by one end toward the other only, or shared by both: said explicitly, never guessed from two
 * links that happen to match.
 */
enum Direction: string
{
    /** What the first end feels toward the second; the second may feel otherwise, in a link of its own. */
    case OneWay = 'one-way';

    /** Felt the same by both ends: siblings, sworn allies, a shared debt. */
    case Mutual = 'mutual';
}
