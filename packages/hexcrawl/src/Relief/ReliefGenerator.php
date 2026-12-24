<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Relief;

/**
 * Draws a relief from its settings: the same settings draw the same altitudes, on every machine.
 *
 * Each octave is value noise on the offset grid of the map: a lattice point every `wavelength` columns and rows gets a
 * height from 0 to `amplitude`, taken from a hash of the seed, the octave and the point, and a hexagon between lattice
 * points gets their bilinear interpolation, in integers. The altitude is the base altitude plus every octave.
 */
final class ReliefGenerator
{
    public function generate(ReliefSettings $settings): HeightMap
    {
        $rows = [];
        for ($row = 0; $row < $settings->rows; ++$row) {
            $cells = [];
            for ($column = 0; $column < $settings->columns; ++$column) {
                $altitude = $settings->baseAltitude;
                foreach ($settings->octaves as $index => $octave) {
                    $altitude += $this->noise($settings->seed, $index, $octave, $column, $row);
                }

                $cells[] = $altitude;
            }

            $rows[] = $cells;
        }

        return HeightMap::fromRows($settings->layout, $rows);
    }

    private function noise(string $seed, int $index, Octave $octave, int $column, int $row): int
    {
        $wavelength = $octave->wavelength;
        $x = intdiv($column, $wavelength);
        $y = intdiv($row, $wavelength);
        $dx = $column % $wavelength;
        $dy = $row % $wavelength;

        $sum = $this->lattice($seed, $index, $octave, $x, $y) * ($wavelength - $dx) * ($wavelength - $dy)
            + $this->lattice($seed, $index, $octave, $x + 1, $y) * $dx * ($wavelength - $dy)
            + $this->lattice($seed, $index, $octave, $x, $y + 1) * ($wavelength - $dx) * $dy
            + $this->lattice($seed, $index, $octave, $x + 1, $y + 1) * $dx * $dy;

        $area = $wavelength * $wavelength;

        // Rounded half up: the sum is never negative.
        return intdiv(2 * $sum + $area, 2 * $area);
    }

    /**
     * The height of a lattice point: the first four bytes of the hash, read big-endian, as a share of the amplitude, so
     * that another amplitude scales the hills where they stand. Changing this changes every relief drawn from kept
     * settings.
     */
    private function lattice(string $seed, int $index, Octave $octave, int $x, int $y): int
    {
        /** @var array{1: int} $word */
        $word = unpack('N', hash('xxh3', $seed."\0".$index."\0".$x."\0".$y, true));

        return $word[1] * ($octave->amplitude + 1) >> 32;
    }
}
