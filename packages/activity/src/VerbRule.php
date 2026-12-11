<?php

declare(strict_types=1);

namespace Tilttek\Activity;

use Tilttek\Activity\Exception\InvalidActivity;
use Tilttek\Activity\Exception\RefusedActivity;

/**
 * What the journal trusts of a verb, or of every verb under a prefix: who may record it, and the bounds of its
 * quantity. A gesture outside them is refused before it is written, as an undeclared verb is.
 *
 * - `source`: `Server`, the application's code only — the default of every verb —, or `Client`, a client authenticated
 *   by a token as well;
 * - `min` and `max`: the quantity of one gesture;
 * - `measure`: the quantity is a reading — the highest level reached, the pages read in a book — which only goes up:
 *   a reading below the member's highest one is refused, and so is one more than `maxStep` above it, or above zero
 *   for the first reading.
 *
 * Two gestures of a measure recorded at the same moment are each checked against the readings already written:
 * the bounds hold against a forged client, not between two requests of the application racing each other.
 */
final readonly class VerbRule
{
    public function __construct(
        public VerbPattern $pattern,
        public Source $source = Source::Server,
        public int $min = 1,
        public int $max = Activity::MAX_QUANTITY,
        public bool $measure = false,
        public ?int $maxStep = null,
    ) {
        if ($min < 1 || $max > Activity::MAX_QUANTITY || $min > $max) {
            throw InvalidActivity::because(\sprintf('The bounds of the verb "%s" are 1 ≤ min ≤ max ≤ %d; %d to %d are not.', $pattern->value, Activity::MAX_QUANTITY, $min, $max));
        }

        if (null !== $maxStep && (!$measure || $maxStep < 1)) {
            throw InvalidActivity::because(\sprintf('A maximal step bounds the rise of a measure, by at least 1; the verb "%s" cannot have one of %d%s.', $pattern->value, $maxStep, $measure ? '' : ' without being a measure'));
        }
    }

    /**
     * A rule from plain values, as the configuration and its export write them.
     *
     * @param array<array-key, mixed> $values `source` (`server` or `client`), `min`, `max`, `measure`, `max_step`
     */
    public static function fromArray(string $pattern, array $values): self
    {
        $unknown = array_diff(array_keys($values), ['source', 'min', 'max', 'measure', 'max_step']);

        if ([] !== $unknown) {
            throw InvalidActivity::because(\sprintf('The rule of the verb "%s" has no setting "%s".', $pattern, implode('", "', $unknown)));
        }

        $source = $values['source'] ?? Source::Server->value;
        $min = $values['min'] ?? 1;
        $max = $values['max'] ?? Activity::MAX_QUANTITY;
        $measure = $values['measure'] ?? false;
        $maxStep = $values['max_step'] ?? null;

        if (!\is_string($source) || !Source::tryFrom($source) instanceof Source || !\is_int($min) || !\is_int($max) || !\is_bool($measure) || (null !== $maxStep && !\is_int($maxStep))) {
            throw InvalidActivity::because(\sprintf('The rule of the verb "%s" takes a source "server" or "client", integers min, max and max_step, and a boolean measure.', $pattern));
        }

        return new self(VerbPattern::fromString($pattern), Source::from($source), $min, $max, $measure, $maxStep);
    }

    /**
     * @return array{source: string, min: int, max: int, measure: bool, max_step: ?int}
     */
    public function toArray(): array
    {
        return ['source' => $this->source->value, 'min' => $this->min, 'max' => $this->max, 'measure' => $this->measure, 'max_step' => $this->maxStep];
    }

    /**
     * How closely the rule names a verb: an exact verb before any prefix, a longer prefix before a shorter one, `*`
     * last.
     */
    public function specificity(): int
    {
        $prefix = $this->pattern->prefix();

        return null === $prefix ? \PHP_INT_MAX : \strlen($prefix);
    }

    public function trusts(Source $source): bool
    {
        return Source::Client === $this->source || Source::Server === $source;
    }

    /**
     * @throws RefusedActivity when the source is not trusted or the quantity is outside the bounds
     */
    public function admit(Activity $activity, Source $source): void
    {
        if (!$this->trusts($source)) {
            throw RefusedActivity::untrusted($activity, $source);
        }

        if ($activity->quantity < $this->min || $activity->quantity > $this->max) {
            throw RefusedActivity::outOfBounds($activity, \sprintf('its quantity is %d to %d, not %d', $this->min, $this->max, $activity->quantity));
        }
    }

    /**
     * Checks a reading of a measure against the member's highest reading of the verb, null when none is recorded.
     *
     * @throws RefusedActivity when the reading goes down or rises by more than the maximal step
     */
    public function admitReading(Activity $activity, ?int $highest): void
    {
        if (!$this->measure) {
            return;
        }

        if (null !== $highest && $activity->quantity < $highest) {
            throw RefusedActivity::outOfBounds($activity, \sprintf('a measure only goes up, and the highest reading is %d, not %d', $highest, $activity->quantity));
        }

        if (null !== $this->maxStep && $activity->quantity - ($highest ?? 0) > $this->maxStep) {
            throw RefusedActivity::outOfBounds($activity, \sprintf('a reading rises by %d at most, from %d to %d here', $this->maxStep, $highest ?? 0, $activity->quantity));
        }
    }
}
