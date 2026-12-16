<?php

declare(strict_types=1);

namespace Tilttek\Progression\Streak;

use Tilttek\Progression\Exception\InvalidProgression;

/**
 * The days of the week a daily streak asks for: the others are neither required nor counted, so that a club that
 * plays on Monday, Wednesday and Friday keeps its streak through the weekend. *Weekdays only*: `Schedule::of(['mon',
 * 'tue', 'wed', 'thu', 'fri'])`.
 */
final readonly class Schedule
{
    public const array DAYS = ['mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6, 'sun' => 7];

    /**
     * @var array<int, string> the days asked for, `mon` to `sun`, by their ISO number, 1 for Monday
     */
    private array $days;

    /**
     * @param list<string> $days
     *
     * @throws InvalidProgression
     */
    private function __construct(array $days)
    {
        $asked = [];

        foreach ($days as $day) {
            $asked[self::DAYS[$day] ?? throw InvalidProgression::because(\sprintf('"%s" is not a day of the week: mon, tue, wed, thu, fri, sat or sun.', $day))] = $day;
        }

        if ([] === $asked || 7 === \count($asked)) {
            throw InvalidProgression::because('A schedule asks for 1 to 6 days of the week; a streak of every day has none.');
        }

        ksort($asked);
        $this->days = $asked;
    }

    /**
     * @param list<string> $days `mon` to `sun`
     *
     * @throws InvalidProgression
     */
    public static function of(array $days): self
    {
        return new self($days);
    }

    /**
     * Whether the day — a number of `StreakUnit::Day` — is asked for. Day 0, 1 January 1970, was a Thursday.
     */
    public function asks(int $day): bool
    {
        return isset($this->days[(($day + 3) % 7 + 7) % 7 + 1]);
    }

    /**
     * The days asked for, `mon` to `sun`, in the order of the week.
     *
     * @return list<string>
     */
    public function days(): array
    {
        return array_values($this->days);
    }
}
