<?php

declare(strict_types=1);

namespace Tilttek\FantasyCalendar\Earth;

/**
 * The place of the moon in the sky, by the low-precision formulae of the Astronomical Almanac: within about 0.3 degree
 * around the present, which moves a rise by a minute or two at middle latitudes.
 *
 * @internal
 */
final readonly class MoonPosition
{
    /**
     * The Unix time of the epoch J2000.0, and the seconds of a Julian century.
     */
    private const int EPOCH = 946_728_000;

    private const int CENTURY = 3_155_760_000;

    /**
     * The terms of the ecliptic longitude and latitude — amplitude, phase and motion per century of a sine, in
     * degrees — and those of the horizontal parallax, of a cosine.
     */
    private const array LONGITUDE = [
        [6.29, 135.0, 477_198.87],
        [-1.27, 259.3, -413_335.36],
        [0.66, 235.7, 890_534.22],
        [0.21, 269.9, 954_397.74],
        [-0.19, 357.5, 35_999.05],
        [-0.11, 186.5, 966_404.03],
    ];

    private const array LATITUDE = [
        [5.13, 93.3, 483_202.02],
        [0.28, 228.2, 960_400.89],
        [-0.28, 318.3, 6_003.15],
        [-0.17, 217.6, -407_332.21],
    ];

    private const array PARALLAX = [
        [0.0518, 135.0, 477_198.87],
        [0.0095, 259.3, -413_335.36],
        [0.0078, 235.7, 890_534.22],
        [0.0028, 269.9, 954_397.74],
    ];

    private const float MEAN_LONGITUDE = 218.32;

    private const float MEAN_MOTION = 481_267.881;

    private const float MEAN_PARALLAX = 0.9508;

    private const float OBLIQUITY = 23.439;

    private const float OBLIQUITY_MOTION = -0.013;

    /**
     * The sidereal time of Greenwich at the epoch, and how far it turns in a century, in degrees.
     */
    private const float SIDEREAL_TIME = 280.46061837;

    private const float SIDEREAL_MOTION = 360.98564736629 * 36_525;

    /**
     * @param float $rightAscension in radians
     * @param float $declination    in radians
     * @param float $parallax       in degrees
     * @param float $siderealTime   that of Greenwich, in radians
     */
    private function __construct(
        public float $rightAscension,
        public float $declination,
        public float $parallax,
        private float $siderealTime,
    ) {
    }

    public static function at(int $timestamp): self
    {
        $centuries = ($timestamp - self::EPOCH) / self::CENTURY;
        $longitude = self::MEAN_LONGITUDE + self::MEAN_MOTION * $centuries;
        $latitude = 0.0;
        $parallax = self::MEAN_PARALLAX;

        foreach (self::LONGITUDE as [$amplitude, $phase, $motion]) {
            $longitude += $amplitude * sin(deg2rad($phase + $motion * $centuries));
        }

        foreach (self::LATITUDE as [$amplitude, $phase, $motion]) {
            $latitude += $amplitude * sin(deg2rad($phase + $motion * $centuries));
        }

        foreach (self::PARALLAX as [$amplitude, $phase, $motion]) {
            $parallax += $amplitude * cos(deg2rad($phase + $motion * $centuries));
        }

        $longitude = deg2rad($longitude);
        $latitude = deg2rad($latitude);
        $obliquity = deg2rad(self::OBLIQUITY + self::OBLIQUITY_MOTION * $centuries);
        $x = cos($latitude) * cos($longitude);
        $y = cos($obliquity) * cos($latitude) * sin($longitude) - sin($obliquity) * sin($latitude);
        $z = sin($obliquity) * cos($latitude) * sin($longitude) + cos($obliquity) * sin($latitude);

        return new self(atan2($y, $x), asin($z), $parallax, deg2rad(self::SIDEREAL_TIME + self::SIDEREAL_MOTION * $centuries));
    }

    /**
     * The altitude of the centre of the moon, in degrees, seen from the centre of the Earth.
     */
    public function altitudeOver(Place $place): float
    {
        $latitude = deg2rad($place->latitude);
        $hourAngle = $this->siderealTime + deg2rad($place->longitude) - $this->rightAscension;

        return rad2deg(asin(sin($latitude) * sin($this->declination) + cos($latitude) * cos($this->declination) * cos($hourAngle)));
    }
}
