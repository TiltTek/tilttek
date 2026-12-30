<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Http;

use DateTimeImmutable;

/**
 * A session as the screens show it to a member.
 *
 * @internal
 */
final readonly class SessionLine
{
    /**
     * @param string  $gameMaster who runs it, by name
     * @param bool    $given      whether a substitute runs it
     * @param ?string $own        the viewer's reply, or null when they have not answered
     * @param bool    $asked      whether the viewer plays in it or runs it
     * @param bool    $runs       whether the viewer is the game master of the series
     * @param bool    $holds      whether the viewer may mark it held
     * @param bool    $open       whether it is planned and has not started
     * @param int     $present    the players not absent
     * @param int     $version    the version shown, which a form that changes the session sends back
     */
    public function __construct(
        public string $id,
        public string $series,
        public string $campaign,
        public DateTimeImmutable $startsAt,
        public DateTimeImmutable $endsAt,
        public string $status,
        public bool $offCalendar,
        public bool $moved,
        public bool $open,
        public string $gameMaster,
        public bool $given,
        public ?string $own,
        public bool $asked,
        public bool $runs,
        public bool $holds,
        public int $present,
        public int $players,
        public int $quorum,
        public TitlePrecision $precision,
        public int $version,
    ) {
    }
}
