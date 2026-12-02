<?php

declare(strict_types=1);

namespace Tilttek\Journal\Event;

/**
 * An entry was drafted, written by hand or assembled from a session.
 */
final readonly class EntryDrafted implements JournalEventInterface
{
    public function __construct(public string $entry, public string $journal)
    {
    }
}
