<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Relief;

use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;

/**
 * One scale of the relief: hills every `wavelength` hexagons, up to `amplitude` metres high. A long wavelength draws
 * the large regions, a short one the details of the terrain.
 */
final readonly class Octave
{
    /**
     * @throws InvalidMap when the wavelength is not 1 to {@see Limits::WAVELENGTH} or the amplitude not 0 to
     *                    {@see Limits::AMPLITUDE}
     */
    public function __construct(public int $wavelength, public int $amplitude)
    {
        Limits::check($wavelength, 1, Limits::WAVELENGTH, 'The wavelength of an octave');
        Limits::check($amplitude, 0, Limits::AMPLITUDE, 'The amplitude of an octave');
    }
}
