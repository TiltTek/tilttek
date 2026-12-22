<?php

declare(strict_types=1);

namespace Tilttek\Progression\Streak;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Phil\Resource\ResourceReference;
use Tilttek\Progression\Exception\InvalidProgression;
use Tilttek\Progression\Names;

/**
 * A stretch of time the site excuses — an outage, a closure, a tournament some members played away —: the days or weeks
 * it touches, in each member's own day, keep the streaks it names alive without adding to them, as a frozen unit does,
 * for the members it names, or for every member. It is kept apart from the activity, so that a rebuild respects it.
 *
 * *The outage of Saturday night*: `new Excuse('outage-2026-12-12', new DateTimeImmutable('2026-12-12 22:00 UTC'), new
 * DateTimeImmutable('2026-12-13 03:00 UTC'))`.
 */
final readonly class Excuse
{
    public const int MAX_KEY_LENGTH = 255;

    /**
     * An excuse spans at most a year: the units it keeps are read one by one.
     */
    public const int MAX_DAYS = 366;

    /**
     * Every streak refreshed reads every excuse: a list longer than this belongs to a group the application excuses
     * otherwise, by freezing its members' days.
     */
    public const int MAX_MEMBERS = 1000;

    /**
     * @var list<ResourceReference>
     */
    public array $members;

    /**
     * @param string                  $key     what the site calls it, 1 to 255 bytes
     * @param list<string>            $streaks the streaks it excuses; every streak when empty
     * @param list<ResourceReference> $members the members it excuses, each once; every member when empty
     *
     * @throws InvalidProgression
     */
    public function __construct(
        public string $key,
        public DateTimeImmutable $from,
        public DateTimeImmutable $until,
        public array $streaks = [],
        array $members = [],
    ) {
        if ('' === $key || \strlen($key) > self::MAX_KEY_LENGTH) {
            throw InvalidProgression::because(\sprintf('An excuse key is 1 to %d bytes.', self::MAX_KEY_LENGTH));
        }

        if ($until <= $from || $until->getTimestamp() - $from->getTimestamp() > self::MAX_DAYS * 86400) {
            throw InvalidProgression::because(\sprintf('An excuse ends after it starts, at most %d days later.', self::MAX_DAYS));
        }

        foreach ($streaks as $streak) {
            Names::check($streak, 'streak');
        }

        $unique = [];

        foreach ($members as $member) {
            $unique[$member->toString()] = $member;
        }

        if (\count($unique) > self::MAX_MEMBERS) {
            throw InvalidProgression::because(\sprintf('An excuse names at most %d members.', self::MAX_MEMBERS));
        }

        $this->members = array_values($unique);
    }

    public function excuses(string $streak): bool
    {
        return [] === $this->streaks || \in_array($streak, $this->streaks, true);
    }

    public function covers(ResourceReference $member): bool
    {
        return [] === $this->members || $this->names($member);
    }

    /**
     * Whether the excuse names the member: what an export of their data lists, and what their erasure takes out.
     */
    public function names(ResourceReference $member): bool
    {
        return array_any($this->members, static fn (ResourceReference $named): bool => $named->equals($member));
    }

    /**
     * The excuse without the member, for their erasure; itself when it does not name them, and null when they were the
     * only one it named, since an excuse that names no one is every member's.
     */
    public function without(ResourceReference $member): ?self
    {
        if (!$this->names($member)) {
            return $this;
        }

        $members = [];

        foreach ($this->members as $named) {
            if (!$named->equals($member)) {
                $members[] = $named;
            }
        }

        return [] === $members ? null : new self($this->key, $this->from, $this->until, $this->streaks, $members);
    }

    /**
     * The units the excuse touches for a member whose days are read in the timezone and start at `dayStart`.
     *
     * @return list<int>
     */
    public function units(StreakUnit $unit, DateTimeZone $timezone, int $dayStart): array
    {
        // The end is excluded: an outage until midnight does not touch the next day.
        return range($unit->index($this->from, $timezone, $dayStart), $unit->index($this->until->sub(new DateInterval('PT1S')), $timezone, $dayStart));
    }
}
