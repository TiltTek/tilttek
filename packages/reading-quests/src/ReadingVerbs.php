<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests;

/**
 * The verbs the library records in the activity journal, which quest steps and goals read.
 */
final class ReadingVerbs
{
    /** A reader opened a book for the first time in this reading; quantity 1. */
    public const string STARTED = 'book.started';

    /** A reader went further in a book; the quantity is the pages or minutes gained. */
    public const string READ = 'book.read';

    /** A reader finished a book; quantity 1. */
    public const string FINISHED = 'book.finished';

    /** Every verb of the library, as a pattern for `Journal` declared verbs or a `Filter`. */
    public const string ALL = 'book.*';

    private function __construct()
    {
    }
}
