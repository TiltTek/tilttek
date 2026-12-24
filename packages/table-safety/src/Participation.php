<?php

declare(strict_types=1);

namespace Tilttek\TableSafety;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Tilttek\TableSafety\SessionZero\Answers;

/**
 * A participant's answers at one table: their lines and veils, their consent checklist and their session zero. Each
 * changes at any moment, even during play. They are sensitive: they say what hurts a person, so they are kept for
 * this table only and leave with the participant's account.
 *
 * `$firstAnsweredAt` is the moment of the participant's first answer at the table and stays when they change their
 * answers; `$updatedAt` is that of their last change. The store gives a participation its rank in each of the two
 * summaries shown to people, `$agreementPlace` and `$pactPlace`, when it first holds an answer to it: the summaries take
 * the participations in that order, so that neither a change nor an answer to the other one ever moves a person from one
 * group to another.
 */
final readonly class Participation
{
    /** The moment of the participant's first answer at the table, kept when they change their answers. */
    public DateTimeImmutable $firstAnsweredAt;

    /**
     * @param ?DateTimeImmutable $firstAnsweredAt the moment of the first answer; that of the last change when null
     * @param ?int               $agreementPlace  the rank among the table's lines, veils and consent, from 1; null until a store gives it
     * @param ?int               $pactPlace       the rank among the table's sessions zero, from 1; null until a store gives it
     */
    public function __construct(
        public ResourceReference $table,
        public ResourceReference $participant,
        public LinesAndVeils $linesAndVeils,
        public ConsentChecklist $consent,
        public Answers $sessionZero,
        public DateTimeImmutable $updatedAt,
        ?DateTimeImmutable $firstAnsweredAt = null,
        public ?int $agreementPlace = null,
        public ?int $pactPlace = null,
    ) {
        $this->firstAnsweredAt = $firstAnsweredAt ?? $updatedAt;
    }

    public static function empty(ResourceReference $table, ResourceReference $participant, DateTimeImmutable $at): self
    {
        return new self($table, $participant, LinesAndVeils::none(), ConsentChecklist::none(), Answers::none(), $at, $at);
    }

    public function withLinesAndVeils(LinesAndVeils $linesAndVeils, DateTimeImmutable $at): self
    {
        return new self($this->table, $this->participant, $linesAndVeils, $this->consent, $this->sessionZero, $at, $this->firstAnsweredAt, $this->agreementPlace, $this->pactPlace);
    }

    public function withConsent(ConsentChecklist $consent, DateTimeImmutable $at): self
    {
        return new self($this->table, $this->participant, $this->linesAndVeils, $consent, $this->sessionZero, $at, $this->firstAnsweredAt, $this->agreementPlace, $this->pactPlace);
    }

    public function withSessionZero(Answers $answers, DateTimeImmutable $at): self
    {
        return new self($this->table, $this->participant, $this->linesAndVeils, $this->consent, $answers, $at, $this->firstAnsweredAt, $this->agreementPlace, $this->pactPlace);
    }

    public function placed(?int $agreementPlace, ?int $pactPlace): self
    {
        return new self($this->table, $this->participant, $this->linesAndVeils, $this->consent, $this->sessionZero, $this->updatedAt, $this->firstAnsweredAt, $agreementPlace, $pactPlace);
    }

    /**
     * The order of the agreement shown to people: by place; without one, after the others, by first answer, then by
     * participant.
     */
    public static function inOrderOfAgreement(self $a, self $b): int
    {
        return self::compare($a, $a->agreementPlace, $b, $b->agreementPlace);
    }

    /**
     * The order of the pact, as that of the agreement.
     */
    public static function inOrderOfPact(self $a, self $b): int
    {
        return self::compare($a, $a->pactPlace, $b, $b->pactPlace);
    }

    /**
     * Whether the participation holds an answer of the agreement: a line, a veil or a consent level.
     */
    public function answersAgreement(): bool
    {
        return !$this->linesAndVeils->isEmpty() || !$this->consent->isEmpty();
    }

    /**
     * Whether the participation holds an answer of the pact: one to the session zero.
     */
    public function answersPact(): bool
    {
        return !$this->sessionZero->isEmpty();
    }

    public function isEmpty(): bool
    {
        return !$this->answersAgreement() && !$this->answersPact();
    }

    private static function compare(self $a, ?int $placeOfA, self $b, ?int $placeOfB): int
    {
        return [$placeOfA ?? \PHP_INT_MAX, $a->firstAnsweredAt, $a->participant->toString()] <=> [$placeOfB ?? \PHP_INT_MAX, $b->firstAnsweredAt, $b->participant->toString()];
    }
}
