<?php

declare(strict_types=1);

namespace Tilttek\Predictions;

use DateTimeImmutable;
use DateTimeZone;
use Tilttek\Predictions\Exception\InvalidPrediction;

/**
 * A question about a dated outcome of an event — who wins the final, whether the campaign ends by its deadline —, with
 * its possible outcomes, the moment predictions close, how they score and the points at stake for each member. The
 * outcomes are the application's keys of the event's results, such as `home`, `away` and `draw`; they hold no colon,
 * so that a member's reference is never an outcome: a question is never about a person. A question on a number has no
 * outcomes but a margin, the gap from the right number at which a prediction earns nothing; its outcome is that number,
 * written in decimal. The moments are kept in UTC.
 */
final readonly class Question
{
    public const int MIN_OUTCOMES = 2;

    public const int MAX_OUTCOMES = 32;

    public const int MAX_POINTS = 1_000_000;

    /** The largest number predicted or declared, and the largest margin; the lowest number is its opposite. */
    public const int MAX_NUMBER = 1_000_000_000;

    public DateTimeImmutable $closesAt;

    public ?DateTimeImmutable $closedAt;

    /**
     * @param list<string> $outcomes empty for a question on a number
     * @param ?int         $margin   for a question on a number, and only for one
     */
    public function __construct(
        public QuestionKey $key,
        public array $outcomes,
        DateTimeImmutable $closesAt,
        public int $points,
        public Scoring $scoring = Scoring::Choice,
        public QuestionStatus $status = QuestionStatus::Open,
        public ?string $outcome = null,
        ?DateTimeImmutable $closedAt = null,
        public ?int $margin = null,
    ) {
        if ((Scoring::Number === $scoring) !== (null !== $margin)) {
            throw InvalidPrediction::because('A question has a margin exactly when it is on a number.');
        }

        if (null !== $margin && ($margin < 1 || $margin > self::MAX_NUMBER)) {
            throw InvalidPrediction::because(\sprintf('A margin is 1 to %d; %d is out of bounds.', self::MAX_NUMBER, $margin));
        }

        if (null !== $margin && [] !== $outcomes) {
            throw InvalidPrediction::because('A question on a number names no outcomes.');
        }

        if (null === $margin && (\count($outcomes) < self::MIN_OUTCOMES || \count($outcomes) > self::MAX_OUTCOMES)) {
            throw InvalidPrediction::because(\sprintf('A question has %d to %d outcomes; this one has %d.', self::MIN_OUTCOMES, self::MAX_OUTCOMES, \count($outcomes)));
        }

        foreach ($outcomes as $candidate) {
            self::checkOutcome($candidate);
        }

        if (\count(array_unique($outcomes)) !== \count($outcomes)) {
            throw InvalidPrediction::because('A question names each outcome once.');
        }

        if ($points < 1 || $points > self::MAX_POINTS) {
            throw InvalidPrediction::because(\sprintf('A question gives 1 to %d points; %d is out of bounds.', self::MAX_POINTS, $points));
        }

        if ((QuestionStatus::Open === $status) !== (!$closedAt instanceof DateTimeImmutable)) {
            throw InvalidPrediction::because('A question is closed at a moment exactly when it is resolved or cancelled.');
        }

        if ((QuestionStatus::Resolved === $status) !== (null !== $outcome)) {
            throw InvalidPrediction::because('A question has an outcome exactly when it is resolved.');
        }

        if (null !== $outcome && !$this->hasOutcome($outcome)) {
            throw InvalidPrediction::because(\sprintf('"%s" is not an outcome of the question "%s".', $outcome, $key->value));
        }

        $utc = new DateTimeZone('UTC');
        $this->closesAt = $closesAt->setTimezone($utc);
        $this->closedAt = $closedAt?->setTimezone($utc);
    }

    /**
     * @throws InvalidPrediction when the outcome is not 1 to 64 lower-case letters, digits, "_", "." or "-"
     */
    public static function checkOutcome(string $outcome): string
    {
        if (1 !== preg_match('/^[a-z0-9][a-z0-9_.-]{0,63}$/D', $outcome)) {
            throw InvalidPrediction::because(\sprintf('An outcome is 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter or a digit; "%s" is not.', $outcome));
        }

        return $outcome;
    }

    /**
     * @throws InvalidPrediction when the number is further from 0 than `MAX_NUMBER`
     */
    public static function checkNumber(int $number): int
    {
        if (abs($number) > self::MAX_NUMBER) {
            throw InvalidPrediction::because(\sprintf('A number is %d to %d; %d is out of bounds.', -self::MAX_NUMBER, self::MAX_NUMBER, $number));
        }

        return $number;
    }

    /**
     * Whether the question may be resolved with the outcome: one of its own, or a number within bounds, in decimal.
     */
    public function hasOutcome(string $outcome): bool
    {
        if (Scoring::Number !== $this->scoring) {
            return \in_array($outcome, $this->outcomes, true);
        }

        return (string) (int) $outcome === $outcome && abs((int) $outcome) <= self::MAX_NUMBER;
    }

    /**
     * Whether the question takes predictions at the moment: open, and before its deadline.
     */
    public function takesPredictionsAt(DateTimeImmutable $moment): bool
    {
        return QuestionStatus::Open === $this->status && $moment < $this->closesAt;
    }

    /**
     * Whether the other question asks the same: the same outcomes in the same order, deadline, points, scoring and
     * margin.
     */
    public function sameAs(self $other): bool
    {
        return $this->key->equals($other->key)
            && $this->outcomes === $other->outcomes
            && $this->closesAt->format('U') === $other->closesAt->format('U')
            && $this->points === $other->points
            && $this->scoring === $other->scoring
            && $this->margin === $other->margin;
    }

    public function resolved(string $outcome, DateTimeImmutable $at): self
    {
        return new self($this->key, $this->outcomes, $this->closesAt, $this->points, $this->scoring, QuestionStatus::Resolved, $outcome, $at, $this->margin);
    }

    public function cancelled(DateTimeImmutable $at): self
    {
        return new self($this->key, $this->outcomes, $this->closesAt, $this->points, $this->scoring, QuestionStatus::Cancelled, null, $at, $this->margin);
    }

    /**
     * The points the pick earns once the question is resolved; 0 while it is not.
     */
    public function pointsFor(Pick $pick): int
    {
        if (null === $this->outcome) {
            return 0;
        }

        return match ($this->scoring) {
            Scoring::Choice => $pick->choice === $this->outcome ? $this->points : 0,
            Scoring::Probability => Brier::points($this->points, Brier::score($pick->percents, $this->outcome)),
            Scoring::Number => null === $this->margin || null === $pick->number ? 0 : Closeness::points($this->points, $this->margin, abs($pick->number - (int) $this->outcome)),
        };
    }
}
