<?php

declare(strict_types=1);

namespace Tilttek\Journal;

/**
 * Whether an entry is still being written — read by its author and the game master only — or published to its
 * audience.
 */
enum EntryState: string
{
    case Draft = 'draft';

    case Published = 'published';
}
