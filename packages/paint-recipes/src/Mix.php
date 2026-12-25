<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes;

use Tilttek\PaintRecipes\Exception\InvalidRecipe;
use Tilttek\PaintRecipes\Internal\Guard;

/**
 * Several paints mixed for a step, with the part of each: two parts of bone for one of sepia.
 */
final readonly class Mix
{
    public const int MIN_PAINTS = 2;

    public const int MAX_PAINTS = 5;

    /**
     * The paints and their proportions, whatever their order: 2 for 1 and 4 for 2 are the same mix. Never the key of a
     * paint, which has no record separator.
     */
    public string $key;

    /**
     * @param list<Part> $parts in the order the author names them
     *
     * @throws InvalidRecipe when the paints are fewer than 2 or more than 5, or one repeats
     */
    public function __construct(
        public array $parts,
    ) {
        Guard::range(\count($parts), self::MIN_PAINTS, self::MAX_PAINTS, 'The paints of a mix');
        $counts = [];
        $divisor = 0;

        foreach ($parts as $part) {
            if (isset($counts[$part->paint->key])) {
                throw InvalidRecipe::because('A mix names each paint once.');
            }

            $counts[$part->paint->key] = $part->parts;
            $divisor = $this->commonDivisor($part->parts, $divisor);
        }

        ksort($counts, \SORT_STRING);
        $this->key = implode("\x1E", array_map(static fn (string $paint, int $count): string => intdiv($count, $divisor)."\x1F".$paint, array_keys($counts), $counts));
    }

    /**
     * @return list<Paint>
     */
    public function paints(): array
    {
        return array_map(static fn (Part $part): Paint => $part->paint, $this->parts);
    }

    private function commonDivisor(int $a, int $b): int
    {
        while (0 !== $b) {
            [$a, $b] = [$b, $a % $b];
        }

        return $a;
    }
}
