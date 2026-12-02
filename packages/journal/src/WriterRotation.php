<?php

declare(strict_types=1);

namespace Tilttek\Journal;

use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Internal\Identifier;

/**
 * Whose turn it is to write the summary of the next session: the first member of the roster who never wrote one, or
 * else the member whose last summary is the oldest. The roster's order breaks ties, so that a table that never wrote
 * takes its turns in the order it gave. Its cost grows with the roster and the writers, and it keeps nothing.
 */
final class WriterRotation
{
    /** The most members a roster holds. */
    public const int MAX_ROSTER = 1_000;

    private function __construct()
    {
    }

    /**
     * @param list<string> $roster  the people who take turns, in the order they take them first
     * @param list<string> $writers who wrote the summaries so far, the oldest first; people out of the roster are passed
     *
     * @throws InvalidJournal when the roster is empty, longer than 1 000, holds a person twice or a value that is not
     *                        an identifier
     */
    public static function next(array $roster, array $writers): string
    {
        if ([] === $roster || \count($roster) > self::MAX_ROSTER) {
            throw InvalidJournal::because(\sprintf('A roster holds 1 to %d people.', self::MAX_ROSTER));
        }

        $members = [];

        foreach ($roster as $person) {
            Identifier::check($person, 'a member of the roster');

            if (isset($members[$person])) {
                throw InvalidJournal::because(\sprintf('The roster holds %s twice.', $person));
            }

            $members[$person] = true;
        }

        $last = [];

        foreach ($writers as $turn => $writer) {
            $last[$writer] = $turn;
        }

        $next = $roster[0];
        $oldest = \PHP_INT_MAX;

        foreach ($roster as $person) {
            $turn = $last[$person] ?? -1;

            if ($turn < $oldest) {
                $next = $person;
                $oldest = $turn;
            }
        }

        return $next;
    }
}
