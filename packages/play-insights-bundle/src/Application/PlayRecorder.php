<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Application;

use DateTimeImmutable;
use DateTimeZone;
use Psr\Clock\ClockInterface;
use Tilttek\PlayInsightsBundle\Application\Contract\TallyStore;
use Tilttek\PlayInsightsBundle\Domain\Exception\InvalidTally;
use Tilttek\PlayInsightsBundle\Domain\StepOutcome;
use Tilttek\PlayInsightsBundle\Domain\TallyKey;

/**
 * Counts what happens in play, on the day it happens in the configured time zone. No method takes a player, a member
 * or a session: the application tells what happened, never to whom.
 */
final readonly class PlayRecorder
{
    /** The most dice one call counts: a pool larger than this is a mistake, not a roll. */
    public const int MAX_DICE = 1_000;

    public function __construct(
        private TallyStore $store,
        private ClockInterface $clock,
        private DateTimeZone $timeZone,
    ) {
    }

    public function stepStarted(string $quest, string $step, ?DateTimeImmutable $at = null): void
    {
        $this->store->add(TallyKey::questStep($quest, $step, StepOutcome::Started), $this->day($at), 1);
    }

    public function stepSucceeded(string $quest, string $step, ?DateTimeImmutable $at = null): void
    {
        $this->store->add(TallyKey::questStep($quest, $step, StepOutcome::Succeeded), $this->day($at), 1);
    }

    public function stepFailed(string $quest, string $step, ?DateTimeImmutable $at = null): void
    {
        $this->store->add(TallyKey::questStep($quest, $step, StepOutcome::Failed), $this->day($at), 1);
    }

    public function badgeUnlocked(string $badge, ?DateTimeImmutable $at = null): void
    {
        $this->store->add(TallyKey::badge($badge), $this->day($at), 1);
    }

    /**
     * A player reached the level on the track. Level 1 is counted only when the application says so, as players start:
     * without it, the drop-off at level 1 is unknown.
     */
    public function levelReached(string $track, int $level, ?DateTimeImmutable $at = null): void
    {
        $this->store->add(TallyKey::level($track, $level), $this->day($at), 1);
    }

    /**
     * Dice of one type rolled, such as `d20`, `d6`, `dF` or `d%`: a roll of 3d6 counts three.
     */
    public function diceRolled(string $die, int $count = 1, ?DateTimeImmutable $at = null): void
    {
        if ($count < 1 || $count > self::MAX_DICE) {
            throw InvalidTally::because(\sprintf('a roll counts from 1 to %d dice, not %d', self::MAX_DICE, $count));
        }

        $this->store->add(TallyKey::die($die), $this->day($at), $count);
    }

    private function day(?DateTimeImmutable $at): string
    {
        return ($at ?? $this->clock->now())->setTimezone($this->timeZone)->format('Y-m-d');
    }
}
