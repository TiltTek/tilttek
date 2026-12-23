<?php

declare(strict_types=1);

namespace Tilttek\Travel;

use Tilttek\Travel\Exception\InvalidTravel;

/**
 * A route and the places its legs join, so two journeys can be compared: a village, a ford, a mill, a pass.
 */
final readonly class Itinerary
{
    /** @var non-empty-list<string> */
    public array $places;

    /** @var non-empty-list<int> the metres from the start to each place, at the same index */
    public array $positions;

    /**
     * @param array<array-key, string> $places the start, the place each leg ends at, in order; never the same twice in
     *                                         a row
     */
    public function __construct(array $places, public Route $route)
    {
        if (\count($places) !== \count($route->legs) + 1) {
            throw InvalidTravel::because(\sprintf('An itinerary of %d legs joins %d places, not %d.', \count($route->legs), \count($route->legs) + 1, \count($places)));
        }

        $slugs = [];
        $positions = [0];
        $last = null;

        foreach ($places as $place) {
            if ($place === $last) {
                throw InvalidTravel::because(\sprintf('A leg joins two different places, not "%s" to itself.', $place));
            }

            $slugs[] = Guard::slug($place, 'A place');
            $last = $place;
        }

        foreach ($route->legs as $index => $leg) {
            $positions[] = $positions[$index] + $leg->metres;
        }

        $this->places = $slugs;
        $this->positions = $positions;
    }

    public function reversed(): self
    {
        return new self(array_reverse($this->places), $this->route->reversed());
    }

    /**
     * The longest stretches both itineraries travel, whichever way each goes. A leg is shared when it joins the same
     * places over the same terrain and metres: two roads between the same towns are not one stretch, and a place where
     * the itineraries only cross is none. A stretch an itinerary travels several times is given each time.
     *
     * @return list<SharedStretch> by position on this itinerary, then on the other
     */
    public function sharedWith(self $other): array
    {
        $stretches = [...$this->stretches($other, true), ...$this->stretches($other, false)];

        usort($stretches, static fn (SharedStretch $a, SharedStretch $b): int => [$a->from, $a->otherFrom] <=> [$b->from, $b->otherFrom]);

        return $stretches;
    }

    /**
     * @return list<SharedStretch>
     */
    private function stretches(self $other, bool $sameWay): array
    {
        $step = $sameWay ? 1 : -1;
        $matches = $this->matches($sameWay ? $other->legKeys() : $other->backwardLegKeys());
        $stretches = [];

        foreach ($matches as $first => $others) {
            foreach ($others as $otherFirst) {
                if (!isset($matches[$first - 1][$otherFirst - $step])) {
                    $last = $first;
                    $otherLast = $otherFirst;

                    while (isset($matches[$last + 1][$otherLast + $step])) {
                        ++$last;
                        $otherLast += $step;
                    }

                    $stretches[] = new SharedStretch(
                        \array_slice($this->places, $first, $last - $first + 2),
                        $this->positions[$first],
                        $this->positions[$last + 1],
                        $other->positions[min($otherFirst, $otherLast)],
                        $other->positions[max($otherFirst, $otherLast) + 1],
                        $sameWay,
                    );
                }
            }
        }

        return $stretches;
    }

    /**
     * @param list<string> $otherKeys
     *
     * @return array<int, array<int, int>> for each leg of this itinerary, the same legs of the other, by their index
     */
    private function matches(array $otherKeys): array
    {
        $byKey = [];

        foreach ($otherKeys as $otherIndex => $key) {
            $byKey[$key][$otherIndex] = $otherIndex;
        }

        return array_map(static fn (string $key): array => $byKey[$key] ?? [], $this->legKeys());
    }

    /**
     * @return list<string>
     */
    private function legKeys(): array
    {
        return array_map(
            fn (int $index, Leg $leg): string => \sprintf('%s %s %s %d', $this->places[$index], $this->places[$index + 1], $leg->terrain, $leg->metres),
            array_keys($this->route->legs),
            $this->route->legs,
        );
    }

    /**
     * @return list<string> the key of each leg as someone coming the other way would travel it
     */
    private function backwardLegKeys(): array
    {
        return array_reverse($this->reversed()->legKeys());
    }
}
