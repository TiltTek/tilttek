<?php

declare(strict_types=1);

namespace Tilttek\Travel;

use Tilttek\Travel\Exception\ImpassableTerrain;

/**
 * How the travellers move: their speed on easy ground and what each terrain costs them.
 *
 * A cost is a percentage of the time easy ground takes: 100 on a road, 250 where a stretch takes two and a half times
 * as long. The same pass may suit walkers and stop a wagon, so the costs belong to the transport, not to the terrain.
 * A terrain the transport does not list cannot be crossed.
 */
final readonly class Transport
{
    public const int MIN_METRES_PER_HOUR = 100;

    public const int MAX_METRES_PER_HOUR = 200_000;

    public const int MIN_COST = 10;

    public const int MAX_COST = 10_000;

    public string $id;

    public int $metresPerHour;

    /** @var array<array-key, int> percent by terrain; a terrain of digits only is an integer key */
    public array $costs;

    /**
     * @param array<array-key, int> $costs percent by terrain, 10 to 10 000
     */
    public function __construct(string $id, int $metresPerHour, array $costs)
    {
        $this->id = Guard::slug($id, 'A transport');
        $this->metresPerHour = Guard::between($metresPerHour, self::MIN_METRES_PER_HOUR, self::MAX_METRES_PER_HOUR, 'The metres per hour of a transport');

        foreach ($costs as $terrain => $cost) {
            Guard::slug((string) $terrain, 'A terrain');
            Guard::between($cost, self::MIN_COST, self::MAX_COST, 'The cost of a terrain');
        }

        $this->costs = $costs;
    }

    public function canCross(string $terrain): bool
    {
        return isset($this->costs[$terrain]);
    }

    /**
     * @throws ImpassableTerrain
     */
    public function costOf(string $terrain): int
    {
        return $this->costs[$terrain] ?? throw ImpassableTerrain::for($this->id, $terrain);
    }

    /**
     * The minutes of moving the route takes at full speed, without pace, fatigue, hazards or rests: enough to compare
     * two ways to the same place for this transport.
     *
     * @return ?int null when the transport cannot cross a terrain of the route
     */
    public function movingMinutes(Route $route): ?int
    {
        $weighted = 0;

        foreach ($route->legs as $leg) {
            if (!$this->canCross($leg->terrain)) {
                return null;
            }

            $weighted += $leg->metres * $this->costs[$leg->terrain];
        }

        // Metres times percent, over metres per hour times 100, in minutes: times 60/100, reduced to 3/5.
        $perFiveMinutes = $this->metresPerHour * 5;

        return intdiv($weighted * 3 + $perFiveMinutes - 1, $perFiveMinutes);
    }

    /**
     * The route this transport travels in the fewest minutes; the first given wins a tie.
     *
     * @return ?Route null when it can cross none of them
     */
    public function quickest(Route ...$routes): ?Route
    {
        $best = null;
        $bestMinutes = \PHP_INT_MAX;

        foreach ($routes as $route) {
            $minutes = $this->movingMinutes($route);

            if (null !== $minutes && $minutes < $bestMinutes) {
                $best = $route;
                $bestMinutes = $minutes;
            }
        }

        return $best;
    }

    /**
     * @return list<string> the terrains of the route this transport cannot cross, each once
     */
    public function blockedOn(Route $route): array
    {
        $blocked = [];

        foreach ($route->legs as $leg) {
            if (!$this->canCross($leg->terrain)) {
                $blocked[$leg->terrain] = $leg->terrain;
            }
        }

        return array_values($blocked);
    }
}
