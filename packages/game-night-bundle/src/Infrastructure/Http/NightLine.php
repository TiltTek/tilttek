<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Http;

use DateTimeImmutable;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNight\Registration;

/**
 * A night in a list, and the head of its page: its facts by their names, and where the viewer stands.
 *
 * @internal
 */
final readonly class NightLine
{
    /**
     * @param string        $venue        the name of the venue, or the words for one without a name to show
     * @param string        $host         the name of the host, or the words for a member without a name to show
     * @param int           $taken        the places held, guests included
     * @param int           $waiting      the members on the waiting list
     * @param bool          $open         whether members sign up, sit and vote now
     * @param ?Registration $registration the viewer's
     * @param ?int          $rank         the viewer's place on the waiting list, from 1
     * @param bool          $runs         whether the viewer runs the night
     */
    public function __construct(
        public string $id,
        public DateTimeImmutable $startsAt,
        public DateTimeImmutable $endsAt,
        public string $venue,
        public string $host,
        public NightStatus $status,
        public int $seats,
        public int $taken,
        public int $waiting,
        public bool $open,
        public bool $started,
        public bool $ended,
        public ?Registration $registration,
        public ?int $rank,
        public bool $runs,
    ) {
    }
}
