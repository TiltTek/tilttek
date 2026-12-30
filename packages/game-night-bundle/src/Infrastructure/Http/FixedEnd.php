<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Http;

use DateTimeInterface;
use Symfony\Component\HttpFoundation\Request;
use Tilttek\GameNight\GameNight;

/**
 * The choice of a host whose night has to end on time, and the minutes they keep to set up and tidy up.
 *
 * @internal
 */
final readonly class FixedEnd
{
    /**
     * @param int $reserved the minutes kept out of the play, 0 to 1440
     */
    public function __construct(
        public bool $chosen = false,
        public int $reserved = 0,
    ) {
    }

    /**
     * The choice in the address: "fixed" is 1, and "reserved" a number of minutes. Another value counts as none.
     */
    public static function asked(Request $request): self
    {
        $reserved = $request->query->getString('reserved');

        return new self(
            '1' === $request->query->getString('fixed'),
            1 === preg_match('/^\d{1,4}$/D', $reserved) ? min((int) $reserved, GameNight::MAX_MINUTES) : 0,
        );
    }

    /**
     * The minutes to play in: the whole night, or what is left of it less the minutes kept when its end cannot move.
     */
    public function minutes(GameNight $night, DateTimeInterface $now): int
    {
        return $this->chosen ? max(0, $night->minutesLeft($now) - $this->reserved) : $night->minutes();
    }
}
