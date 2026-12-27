<?php

declare(strict_types=1);

namespace Tilttek\Downtime;

use Tilttek\Downtime\Exception\InvalidDowntime;
use Tilttek\Downtime\Internal\Identifier;

/**
 * What a character needs before it chooses an activity: another activity of the same rules completed, which chains
 * projects step after step, or a measure the system names — a skill, a rank, a renown — at a minimum.
 */
final readonly class Requirement
{
    /** The highest minimum of a measure. */
    public const int MAX_MINIMUM = 1_000_000;

    /**
     * @param string|null  $activity the key of the activity to complete, or null for a measure
     * @param list<string> $outcomes the outcomes that count, or none when any does
     * @param string|null  $measure  the key of the measure, or null for an activity
     * @param int          $minimum  the least value of the measure, 0 for an activity
     */
    private function __construct(public ?string $activity, public array $outcomes, public ?string $measure, public int $minimum)
    {
    }

    /**
     * An activity the character completed: an entry of its log, confirmed, on which it spent at least a day.
     *
     * @param list<string> $outcomes the outcomes that count, each once, or none when any does
     *
     * @throws InvalidDowntime when a key is not one, or the outcomes are too many or come twice
     */
    public static function completed(string $activity, array $outcomes = []): self
    {
        Identifier::key($activity, 'an activity');

        foreach ($outcomes as $outcome) {
            Identifier::key($outcome, 'an outcome');
        }

        $twice = Identifier::twice($outcomes);

        if (null !== $twice) {
            throw InvalidDowntime::because(\sprintf('The outcome %s comes twice in a requirement.', $twice));
        }

        if (\count($outcomes) > Activity::MAX_OUTCOMES) {
            throw InvalidDowntime::because(\sprintf('A requirement names at most %d outcomes.', Activity::MAX_OUTCOMES));
        }

        return new self($activity, $outcomes, null, 0);
    }

    /**
     * A measure of the character, as `Contract\Measures` gives it, at the minimum or above.
     *
     * @param int $minimum 1 to `MAX_MINIMUM`
     *
     * @throws InvalidDowntime when the key is not one, or the minimum is out of its bounds
     */
    public static function atLeast(string $measure, int $minimum): self
    {
        Identifier::key($measure, 'a measure');

        if ($minimum < 1 || $minimum > self::MAX_MINIMUM) {
            throw InvalidDowntime::because(\sprintf('The minimum of a measure is 1 to %d.', self::MAX_MINIMUM));
        }

        return new self(null, [], $measure, $minimum);
    }

    /**
     * Whether the outcomes a character confirmed for the activity meet the requirement.
     *
     * @param list<string> $confirmed
     */
    public function acceptsOutcomes(array $confirmed): bool
    {
        return [] !== ([] === $this->outcomes ? $confirmed : array_intersect($this->outcomes, $confirmed));
    }
}
