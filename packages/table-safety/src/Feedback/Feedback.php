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
 * or take them back. `$place` is their rank in the session, which the store gives them when it first keeps them: the
 * summary takes the participants in its order, so that neither a change nor two of the same second ever move a person
 * from one group to another.
 */
final readonly class Feedback
{
    /** The kind of the reference that stands for a participant whose stars and wishes were erased or purged. */
    public const string VACATED = 'vacated';

    /** The moment of the participant's first stars or wishes for the session, kept when they change them. */
    public DateTimeImmutable $firstGivenAt;

    /**
     * @param ?DateTimeImmutable $firstGivenAt the moment of the first stars or wishes; `$givenAt` when null
     * @param ?int               $place        the rank among the session's, from 1; null until a store gives it
     */
    public function __construct(
        public ResourceReference $table,
        public string $session,
        public ResourceReference $participant,
        public StarsAndWishes $starsAndWishes,
        public DateTimeImmutable $givenAt,
        ?DateTimeImmutable $firstGivenAt = null,
        public ?int $place = null,
    ) {
        self::assertSession($session);
        $this->firstGivenAt = $firstGivenAt ?? $givenAt;
    }

    public function placed(int $place): self
    {
        return new self($this->table, $this->session, $this->participant, $this->starsAndWishes, $this->givenAt, $this->firstGivenAt, $place);
    }

    /**
     * The place without the person: no reference, no stars or wishes, and no moment but the first one, which orders the
     * places of a store that gives no rank. A session that keeps it never lets the participants after it change groups.
     */
    public function vacated(): self
    {
        return new self($this->table, $this->session, ResourceReference::of(self::VACATED, sodium_bin2hex(random_bytes(16))), new StarsAndWishes(), $this->firstGivenAt, $this->firstGivenAt, $this->place);
    }

    public function isVacated(): bool
    {
        return self::VACATED === $this->participant->key;
    }

    /**
     * The order of the summary: by place; without one, after the others, by first stars or wishes, then by participant.
     */
    public static function inOrderOfFirstAnswer(self $a, self $b): int
    {
        return [$a->place ?? \PHP_INT_MAX, $a->firstGivenAt, $a->participant->toString()] <=> [$b->place ?? \PHP_INT_MAX, $b->firstGivenAt, $b->participant->toString()];
    }

    public static function assertSession(string $session): void
    {
        if (!Key::isValid($session)) {
            throw InvalidAnswer::because(\sprintf('"%s" is not a session key.', InvalidAnswer::excerpt($session)));
        }
    }
}
