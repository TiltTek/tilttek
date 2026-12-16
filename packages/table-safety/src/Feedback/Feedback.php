<?php

declare(strict_types=1);

namespace Tilttek\TableSafety\Feedback;

use DateTimeImmutable;
use Phil\ContentWarnings\Key;
use Phil\Resource\ResourceReference;
use Tilttek\TableSafety\Exception\InvalidAnswer;

/**
 * The stars and wishes a participant gave after one session of a table. A session is named by a key the application
 * chooses, such as `2026-11-12` or `session-3`.
 *
 * `$firstGivenAt` is the moment the participant first gave stars or wishes for the session and stays when they change
 * or take them back: the summary takes the participants in its order, so that a change never moves a person from one
 * group to another.
 */
final readonly class Feedback
{
    /** The moment of the participant's first stars or wishes for the session, kept when they change them. */
    public DateTimeImmutable $firstGivenAt;

    /**
     * @param ?DateTimeImmutable $firstGivenAt the moment of the first stars or wishes; `$givenAt` when null
     */
    public function __construct(
        public ResourceReference $table,
        public string $session,
        public ResourceReference $participant,
        public StarsAndWishes $starsAndWishes,
        public DateTimeImmutable $givenAt,
        ?DateTimeImmutable $firstGivenAt = null,
    ) {
        self::assertSession($session);
        $this->firstGivenAt = $firstGivenAt ?? $givenAt;
    }

    /**
     * The order of the summary: by first stars or wishes, then by participant for those given at the same moment.
     */
    public static function inOrderOfFirstAnswer(self $a, self $b): int
    {
        return [$a->firstGivenAt, $a->participant->toString()] <=> [$b->firstGivenAt, $b->participant->toString()];
    }

    public static function assertSession(string $session): void
    {
        if (!Key::isValid($session)) {
            throw InvalidAnswer::because(\sprintf('"%s" is not a session key.', InvalidAnswer::excerpt($session)));
        }
    }
}
