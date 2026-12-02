<?php

declare(strict_types=1);

namespace Tilttek\Journal\Event;

use Tilttek\Journal\Genre;

/**
 * An entry was published: its genre and its author come with it, so that a listener rewards the writer of a session's
 * summary, or notes the pages it mentions, without reading it first.
 */
final readonly class EntryPublished implements JournalEventInterface
{
    public function __construct(public string $entry, public string $journal, public Genre $genre, public string $author)
    {
    }
}
