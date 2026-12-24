<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Place;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\Orientation;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;

/**
 * A lighthouse and the sector it lights, clockwise from one heading to another. A headland or a tower that hides the
 * light is not its concern: `Axial::fieldOfView()` of `tilttek/grid` says what is in sight.
 */
final readonly class Lighthouse
{
    /**
     * The sines and cosines are rounded to a billionth before they multiply whole coordinates: enough to put every
     * hexagon on its true side of a whole heading.
     */
    private const int PRECISION = 1_000_000_000;

    /**
     * @param int  $from   the heading the sector starts at, in degrees clockwise from the north; any number counts
     *                     round the circle
     * @param int  $to     the heading it ends at; the same as the start lights the whole circle
     * @param int  $metres the reach of the light, 1 to {@see Limits::METRES}
     * @param bool $lit    false when the light is out: it reaches nothing
     *
     * @throws InvalidMap when the lighthouse is too far from the origin or its reach is out of its bounds
     */
    public function __construct(
        public Axial $hex,
        public int $from,
        public int $to,
        public int $metres,
        public bool $lit = true,
    ) {
        Limits::hex($hex, 'a lighthouse');
        Limits::check($metres, 1, Limits::METRES, 'The reach of a lighthouse');
    }

    /**
     * Whether the light reaches the centre of a hexagon; the two headings and the last metre are lit.
     *
     * @throws InvalidMap when the hexagon is too far from the origin
     */
    public function reaches(Axial $hex, MapScale $scale): bool
    {
        return $scale->isWithin($this->hex, $hex, $this->metres) && $this->lit && $this->isInSector($hex, $scale->orientation);
    }

    private function isInSector(Axial $hex, Orientation $orientation): bool
    {
        $width = $this->heading($this->heading($this->to) - $this->heading($this->from));
        if (0 === $width) {
            return true;
        }

        $fromStart = $this->clockwiseOf($this->from, $hex, $orientation);
        $fromEnd = $this->clockwiseOf($this->to, $hex, $orientation);

        // A sector wider than half a circle is what the narrow one, from its end back to its start, leaves.
        return $width <= 180 ? $fromStart >= 0 && $fromEnd <= 0 : $fromStart >= 0 || $fromEnd <= 0;
    }

    /**
     * Positive when a hexagon lies in the half circle clockwise of a heading, zero on its line, negative on the other
     * side.
     */
    private function clockwiseOf(int $heading, Axial $hex, Orientation $orientation): int
    {
        $q = $hex->q - $this->hex->q;
        $r = $hex->r - $this->hex->r;
        $angle = deg2rad($this->heading($heading));

        return match ($orientation) {
            Orientation::Pointy => (2 * $q + $r) * $this->scaled(cos($angle)) + $r * $this->scaled(sqrt(3) * sin($angle)),
            Orientation::Flat => $q * $this->scaled(sqrt(3) * cos($angle)) + (2 * $r + $q) * $this->scaled(sin($angle)),
        };
    }

    private function heading(int $degrees): int
    {
        return ($degrees % 360 + 360) % 360;
    }

    private function scaled(float $ratio): int
    {
        return (int) round($ratio * self::PRECISION);
    }
}
