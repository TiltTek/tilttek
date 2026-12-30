<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Progression;

use Tilttek\Activity\Activity;
use Tilttek\Activity\Appended;
use Tilttek\Activity\Exception\IdempotencyConflict;
use Tilttek\Activity\Journal;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;
use Tilttek\LarpCheckin\ExperienceAward;
use Tilttek\LarpCheckin\Names;

/**
 * Writes an award to the journal of `tilttek/activity`, where `tilttek/progression` reads it: one activity for each
 * participant, whose quantity is the points. A participant has one activity per game, so an award written twice gives
 * its points once, and one participant's experience is taken back without touching the others'.
 */
final readonly class ExperienceJournal
{
    /** The verb a rule of progression reads. */
    public const string VERB = 'larp.attended';

    public function __construct(
        private Journal $journal,
        private ExperienceSubjects $subjects,
    ) {
    }

    /**
     * Writes the award, dated when it was given. Stopped halfway, it is written again whole: what is there is kept.
     */
    public function record(ExperienceAward $award): ExperienceReport
    {
        $subjects = $this->subjects->of($award->event, $award->recipients);
        $activities = [];
        $unmatched = [];

        // Every reference is read before the first activity is written: a malformed one leaves the journal as it was.
        foreach ($award->recipients as $participant) {
            $subject = $subjects[$participant] ?? null;

            if (!$subject instanceof ExperienceSubject) {
                $unmatched[] = $participant;

                continue;
            }

            $activities[] = [$participant, Activity::of($this->key($award->event, $participant), $subject->member, self::VERB, $award->awardedAt, $subject->character, $award->points)];
        }

        $recorded = [];
        $already = [];
        $cancelled = [];
        $conflicting = [];

        foreach ($activities as [$participant, $activity]) {
            try {
                $new = $this->journal->record($activity)->new;
            } catch (IdempotencyConflict) {
                $conflicting[] = $participant;

                continue;
            }

            if ($new) {
                $recorded[] = $participant;
            } elseif ($this->journal->isCancelled($activity->key)) {
                $cancelled[] = $participant;
            } else {
                $already[] = $participant;
            }
        }

        return new ExperienceReport($recorded, $already, $cancelled, $conflicting, $unmatched);
    }

    /**
     * Takes back the experience one participant received for a game, for good; false when they received none. Taken back
     * again, it changes nothing.
     *
     * @throws InvalidLarpCheckin when an identifier is not one
     */
    public function cancel(string $event, string $participant): bool
    {
        return $this->journal->cancel($this->key(Names::id($event, 'A game identifier'), Names::id($participant, 'A participant identifier'))) instanceof Appended;
    }

    /**
     * A digest, since two identifiers of 128 characters pass the 255 of a key; neither holds the space between them.
     */
    private function key(string $event, string $participant): string
    {
        return 'larp-checkin:'.hash('sha256', $event.' '.$participant);
    }
}
