<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application;

use Symfony\Component\Clock\Clock;
use Tilttek\GameNight\Exception\NightConflict;

/**
 * Makes a change again when somebody else changed the night meanwhile: two members who sign up at once both get an
 * answer. The library raises its events only once the night is kept, so that none is raised twice.
 *
 * Each attempt waits first, at random and within a bound that doubles: when fifty members sign up at the opening of a
 * night, attempts made at once would meet again and again, and most members would be turned away.
 *
 * @internal
 */
final class Attempts
{
    private const int MOST = 10;

    /** The longest pauses, in milliseconds: the first, then the one no pause goes over. */
    private const int FIRST = 25;

    private const int LONGEST = 400;

    private function __construct()
    {
    }

    /**
     * @template T
     *
     * @param callable(): T $change reads the night anew each time it is called
     *
     * @return T
     *
     * @throws NightConflict when the night changed under each attempt
     */
    public static function run(callable $change): mixed
    {
        for ($attempt = 1; true; ++$attempt) {
            try {
                return $change();
            } catch (NightConflict $conflict) {
                if (self::MOST === $attempt) {
                    throw $conflict;
                }

                Clock::get()->sleep(random_int(0, min(self::LONGEST, self::FIRST * 2 ** ($attempt - 1))) / 1_000);
            }
        }
    }
}
