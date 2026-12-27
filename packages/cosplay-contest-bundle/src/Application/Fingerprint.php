<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application;

use DateTimeImmutable;
use Tilttek\CosplayContest\Entry;

/**
 * What a form keeps of the state it shows, so that it never puts back what somebody changed meanwhile, such as a
 * contestant who left the group.
 *
 * @internal
 */
final class Fingerprint
{
    private function __construct()
    {
    }

    /**
     * The entry without its music, which a form never puts back, and whether the agreement of a guardian is to confirm.
     */
    public static function entry(Entry $entry, bool $isUnconfirmed = false): string
    {
        return self::of([$entry->contestants, $entry->character, $entry->source, $entry->stageSeconds, $entry->photos->value, $entry->minor, $entry->guardianConsent, $isUnconfirmed]);
    }

    /**
     * The settings of a contest, without its entries.
     */
    public static function settings(Show $show): string
    {
        $contest = $show->contest;
        $timetable = $show->timetable;

        return self::of([
            $contest->name,
            $contest->divisions,
            $contest->entriesPerPerson,
            $contest->changeoverSeconds,
            array_map(static fn (?DateTimeImmutable $moment): ?int => $moment?->getTimestamp(), [$contest->opens, $contest->closes, $timetable->showAt, $timetable->judgingOpens, $timetable->judgingCloses, $timetable->voteOpens, $timetable->voteCloses]),
            $show->published,
            $show->bestInShow,
        ]);
    }

    /**
     * @param list<mixed> $state
     */
    private static function of(array $state): string
    {
        return hash('xxh128', json_encode($state, \JSON_THROW_ON_ERROR));
    }
}
