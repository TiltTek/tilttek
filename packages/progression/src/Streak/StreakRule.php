<?php

declare(strict_types=1);

namespace Tilttek\Progression\Streak;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Context;
use Tilttek\Activity\Verbs;
use Tilttek\Progression\Exception\InvalidProgression;
use Tilttek\Progression\Names;

/**
 * A streak: the days — or weeks — in a row a member makes one of the gestures it reads, with the facts the activity's
 * context must hold, the grace it gives, if any, the days of the week it asks for, how long after a unit ends a
 * gesture of that unit still counts for it, and how many units a year a member may pause it.
 *
 * *Seven days of play in a row, one day forgiven a week*: `new StreakRule('daily-play', ['game.played'],
 * StreakUnit::Day, new Grace(1, 7))`.
 */
final readonly class StreakRule
{
    public Verbs $verbs;

    public Context $conditions;

    /**
     * @param list<string>                   $verbs
     * @param array<string, bool|int|string> $context
     */
    public function __construct(
        public string $name,
        array $verbs,
        public StreakUnit $unit = StreakUnit::Day,
        public ?Grace $grace = null,
        array $context = [],
        public ?Schedule $schedule = null,
        public ?int $catchUp = null,
        public int $pausePerYear = 0,
    ) {
        Names::check($name, 'streak');

        if ([] === $verbs) {
            throw InvalidProgression::because(\sprintf('The streak "%s" reads at least one verb.', $name));
        }

        if ($schedule instanceof Schedule && StreakUnit::Day !== $unit) {
            throw InvalidProgression::because(\sprintf('The streak "%s" counts weeks: only a daily streak has a schedule.', $name));
        }

        if (null !== $catchUp && ($catchUp < 1 || $catchUp >= StreakUnit::MINUTES_A_DAY)) {
            throw InvalidProgression::because(\sprintf('The streak "%s" catches up 1 to 1439 minutes after a unit ends; %d is not.', $name, $catchUp));
        }

        if ($pausePerYear < 0 || $pausePerYear > Excuse::MAX_DAYS) {
            throw InvalidProgression::because(\sprintf('The streak "%s" is paused 0 to %d units a year; %d is not.', $name, Excuse::MAX_DAYS, $pausePerYear));
        }

        $this->verbs = Verbs::of($verbs);
        $this->conditions = new Context($context);
    }

    /**
     * The unit a gesture counts for: its own; with a catch-up, its own only while the catch-up after its unit ends has
     * not run out when it is recorded, the unit it is recorded in after that.
     */
    public function unitOf(DateTimeImmutable $occurredAt, DateTimeImmutable $recordedAt, DateTimeZone $timezone, int $dayStart): int
    {
        $unit = $this->unit->index($occurredAt, $timezone, $dayStart);

        if (null === $this->catchUp || $unit >= $this->unit->index($recordedAt->sub(new DateInterval(\sprintf('PT%dM', $this->catchUp))), $timezone, $dayStart)) {
            return $unit;
        }

        return $this->unit->index($recordedAt, $timezone, $dayStart);
    }

    /**
     * Whether the unit asks for a gesture: every unit, unless a schedule leaves it out.
     */
    public function asks(int $unit): bool
    {
        return !$this->schedule instanceof Schedule || $this->schedule->asks($unit);
    }

    public function matches(Activity $activity): bool
    {
        return $this->verbs->allows($activity->verb)
            && array_all($this->conditions->values, static fn (bool|int|string $value, string $name): bool => $activity->context->get($name) === $value);
    }
}
