<?php

declare(strict_types=1);

namespace Tilttek\Bingo;

use Tilttek\Bingo\Exception\InvalidBingo;

/**
 * The squares a game draws its cards from, each identifier once, at most `MOST_SQUARES`.
 */
final readonly class SquarePool
{
    public const int MOST_SQUARES = 500;

    /** @var non-empty-list<Square> */
    public array $squares;

    /** @var array<string, Square> */
    private array $byId;

    /**
     * @param list<Square> $squares
     */
    public function __construct(array $squares)
    {
        if ([] === $squares || \count($squares) > self::MOST_SQUARES) {
            throw InvalidBingo::because(\sprintf('A pool holds 1 to %d squares; this one holds %d.', self::MOST_SQUARES, \count($squares)));
        }

        $byId = [];

        foreach ($squares as $square) {
            if (isset($byId[$square->id])) {
                throw InvalidBingo::because(\sprintf('Two squares of the pool are %s.', $square->id));
            }

            $byId[$square->id] = $square;
        }

        $this->squares = $squares;
        $this->byId = $byId;
    }

    public function count(): int
    {
        return \count($this->squares);
    }

    /**
     * The squares by difficulty, the easiest first, those without one under 0.
     *
     * @return non-empty-array<int, non-empty-list<Square>>
     */
    public function byDifficulty(): array
    {
        $levels = [];

        foreach ($this->squares as $square) {
            // A game stored before the difficulty was kept reads back with squares that do not have the property.
            $levels[$square->difficulty ?? 0][] = $square;
        }

        ksort($levels);

        return $levels;
    }

    /**
     * How many squares of each difficulty a card of this many squares holds, those without one under 0: each level has
     * its share of the pool, and the cells left by the rounding go to the levels it cut the most, the easiest first
     * when they are even.
     *
     * @param int $squares at most the squares of the pool
     *
     * @return non-empty-array<int, int>
     */
    public function mix(int $squares): array
    {
        if ($squares < 1 || $squares > $this->count()) {
            throw InvalidBingo::because(\sprintf('A card holds 1 to %d squares of this pool; %d is not allowed.', $this->count(), $squares));
        }

        $mix = [];
        $cut = [];

        foreach ($this->byDifficulty() as $level => $of) {
            $mix[$level] = intdiv($squares * \count($of), $this->count());
            $cut[$level] = $squares * \count($of) % $this->count();
        }

        arsort($cut);

        foreach (\array_slice(array_keys($cut), 0, $squares - array_sum($mix)) as $level) {
            ++$mix[$level];
        }

        return $mix;
    }

    public function has(string $square): bool
    {
        return isset($this->byId[$square]);
    }

    public function get(string $square): Square
    {
        return $this->byId[$square] ?? throw InvalidBingo::because(\sprintf('The pool has no square %s.', $square));
    }
}
