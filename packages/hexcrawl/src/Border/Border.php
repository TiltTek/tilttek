<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Border;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\Cube;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;
use Tilttek\Hexcrawl\Plane;

/**
 * The border of a realm: straight sides from stone to stone, the last joined to the first.
 */
final readonly class Border
{
    /**
     * @var list<Axial>
     */
    public array $stones;

    /**
     * @param list<Axial> $stones 3 to {@see Limits::BORDER}, in order; the first may be given again at the end
     *
     * @throws InvalidMap when there are too few or too many stones, one is too far from the origin, or two in a row are
     *                    on the same hexagon
     */
    public function __construct(array $stones)
    {
        if (\count($stones) > 1 && $stones[0]->equals($stones[\count($stones) - 1])) {
            array_pop($stones);
        }

        Limits::check(\count($stones), 3, Limits::BORDER, 'The stones of a border');
        $this->stones = $stones;
        foreach ($this->sides() as $index => [$from, $to]) {
            Limits::hex($from, 'a border');
            if ($from->equals($to)) {
                throw InvalidMap::because(\sprintf('Stone %d of the border, %s, is on the hexagon of the next one.', $index, $from->key()));
            }
        }
    }

    /**
     * The places where the border crosses or touches itself, for the game master to correct the order of the stones:
     * one for each pair of sides that do not follow each other. When two sides overlap, the place is the first end they
     * share.
     *
     * @return list<BorderCrossing>
     */
    public function crossings(): array
    {
        $crossings = [];
        $sides = $this->sides();
        foreach ($sides as $first => [$a, $b]) {
            // The last side leads to the first one: they follow each other too.
            foreach (\array_slice($sides, $first + 2, 0 === $first ? -1 : null, true) as $second => [$c, $d]) {
                $hex = $this->meeting($a, $b, $c, $d);
                if ($hex instanceof Axial) {
                    $crossings[] = new BorderCrossing($first, $second, $hex);
                }
            }
        }

        return $crossings;
    }

    /**
     * Where a place lies. On a border that crosses itself the answer follows the even-odd rule, which may surprise:
     * read {@see self::crossings()} first.
     *
     * @throws InvalidMap when the place is too far from the origin
     */
    public function sideOf(Axial $place): Side
    {
        Limits::hex($place, 'a place');
        $isInside = false;
        foreach ($this->sides() as [$from, $to]) {
            if ($this->isOnSide($place, $from, $to)) {
                return Side::OnBorder;
            }

            // A side that spans the row of the place is crossed by the half-line towards the greater q when the place
            // lies on its lesser side.
            if ($from->r > $place->r !== $to->r > $place->r
                && (Plane::turn($from, $to, $place) <=> 0) === ($to->r <=> $from->r)) {
                $isInside = !$isInside;
            }
        }

        return $isInside ? Side::Inside : Side::Outside;
    }

    /**
     * @return list<array{Axial, Axial}>
     */
    private function sides(): array
    {
        $sides = [];
        foreach ($this->stones as $index => $stone) {
            $sides[] = [$stone, $this->stones[$index + 1] ?? $this->stones[0]];
        }

        return $sides;
    }

    private function isOnSide(Axial $place, Axial $from, Axial $to): bool
    {
        return 0 === Plane::turn($from, $to, $place)
            && ($place->q - $from->q) * ($place->q - $to->q) + ($place->r - $from->r) * ($place->r - $to->r) <= 0;
    }

    /**
     * The hexagon where the side from a to b meets the side from c to d.
     */
    private function meeting(Axial $a, Axial $b, Axial $c, Axial $d): ?Axial
    {
        foreach ([[$a, $c, $d], [$b, $c, $d], [$c, $a, $b], [$d, $a, $b]] as [$end, $from, $to]) {
            if ($this->isOnSide($end, $from, $to)) {
                return $end;
            }
        }

        $ofA = Plane::turn($c, $d, $a);
        $ofB = Plane::turn($c, $d, $b);
        if (($ofA <=> 0) === ($ofB <=> 0) || (Plane::turn($a, $b, $c) <=> 0) === (Plane::turn($a, $b, $d) <=> 0)) {
            return null;
        }

        // The meeting point is a + (b - a) × |ofA| / (|ofA| + |ofB|).
        $part = abs($ofA);
        $whole = $part + abs($ofB);
        $q = $a->q * $whole + ($b->q - $a->q) * $part;
        $r = $a->r * $whole + ($b->r - $a->r) * $part;

        return Cube::nearest($q, $r, -$q - $r, $whole)->toAxial();
    }
}
