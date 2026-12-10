<?php

declare(strict_types=1);

namespace Tilttek\Travel;

use Tilttek\Travel\Exception\InvalidTravel;

/**
 * The legs of a journey, in the order they are travelled. Positions are metres from the start of this route.
 */
final readonly class Route
{
    public const int MAX_LEGS = 1_000;

    /** @var non-empty-list<Leg> */
    public array $legs;

    public int $metres;

    /**
     * @param array<array-key, Leg> $legs 1 to 1 000
     */
    public function __construct(array $legs)
    {
        if ([] === $legs || \count($legs) > self::MAX_LEGS) {
            throw InvalidTravel::because(\sprintf('A route has 1 to %d legs, not %d.', self::MAX_LEGS, \count($legs)));
        }

        $this->legs = array_values($legs);
        $this->metres = array_sum(array_map(static fn (Leg $leg): int => $leg->metres, $this->legs));
    }

    public static function of(Leg $leg, Leg ...$legs): self
    {
        return new self([$leg, ...$legs]);
    }

    /**
     * The way back, so its stages are cut from its own start: reversing the outbound stages would leave the short
     * day at the start of the return.
     */
    public function reversed(): self
    {
        return new self(array_reverse($this->legs));
    }

    /**
     * The rest of the route from where the travellers really are, such as the spot where they turned back or made
     * camp off schedule.
     *
     * @param int $position metres from the start, 0 up to but not including the end
     */
    public function from(int $position): self
    {
        Guard::between($position, 0, $this->metres - 1, 'A starting position');
        $rest = [];

        foreach ($this->legs as $leg) {
            if ($position >= $leg->metres) {
                $position -= $leg->metres;

                continue;
            }

            $rest[] = 0 === $position ? $leg : new Leg($leg->terrain, $leg->metres - $position);
            $position = 0;
        }

        return new self($rest);
    }

    /**
     * The terrain under a position; a position where two legs meet belongs to the leg that starts there.
     */
    public function terrainAt(int $position): string
    {
        Guard::between($position, 0, $this->metres, 'A position');

        foreach ($this->legs as $leg) {
            if ($position < $leg->metres) {
                return $leg->terrain;
            }

            $position -= $leg->metres;
        }

        return $this->legs[\count($this->legs) - 1]->terrain;
    }
}
