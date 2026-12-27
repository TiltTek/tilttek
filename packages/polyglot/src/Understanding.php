<?php

declare(strict_types=1);

namespace Tilttek\Polyglot;

/**
 * How much of a message a character gets.
 */
enum Understanding: string
{
    /** Every word. */
    case Full = 'full';

    /** Some words; the others are obscured. */
    case Partial = 'partial';

    /** The sounds of the original wording, without its meaning. */
    case SoundedOut = 'sounded-out';

    /** Nothing: every word is obscured, save those known to everyone. */
    case None = 'none';
}
