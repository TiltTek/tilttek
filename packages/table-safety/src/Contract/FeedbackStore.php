<?php

declare(strict_types=1);

namespace Tilttek\TableSafety\Contract;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Tilttek\TableSafety\Feedback\Feedback;

/**
 * Where the stars and wishes of each session are kept, one feedback per table, session and participant.
 */
interface FeedbackStore
{
    /**
     * Keeps the feedback instead of the one of its table, session and participant, with the `$place` of that one; the
     * first one of a participant takes the place after the session's last, the vacated ones counted. Two that arrive
     * together never share a place.
     */
    public function save(Feedback $feedback): void;

    /**
     * @return list<Feedback> the session's, in no order that tells who answered first
     */
    public function ofSession(ResourceReference $table, string $session): array;

    /**
     * @return list<Feedback> the participant's, at every table
     */
    public function ofParticipant(ResourceReference $participant): array;

    /**
     * Takes the participant's feedback out of every table, each replaced by `Feedback::vacated()` while the session holds
     * another participant's; the number taken out.
     */
    public function eraseParticipant(ResourceReference $participant): int;

    /**
     * Takes out the feedback of every table last given before a moment, each replaced by `Feedback::vacated()` while the
     * session holds a later one; the number taken out, the places already vacated left out.
     */
    public function purge(DateTimeImmutable $before): int;
}
