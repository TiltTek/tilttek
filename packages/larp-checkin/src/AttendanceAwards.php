<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin;

use Psr\Clock\ClockInterface;
use Tilttek\LarpCheckin\Exception\AwardRefused;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;

/**
 * Gives experience to everyone who came to a game, in one record, from the presence the gates recorded: never from a
 * list typed after the game. It records nothing itself — the application keeps the award it returns where it keeps
 * experience, once per game — and keeps nothing between two calls.
 */
final readonly class AttendanceAwards
{
    public function __construct(
        private SiteRegister $register,
        private ClockInterface $clock,
    ) {
    }

    /**
     * The award of a game to the participants of the roles named who came in at least once; players alone when no
     * role is named.
     *
     * @throws AwardRefused       when nobody of these roles came in
     * @throws InvalidLarpCheckin when a value is out of its shape or its bounds, or the roster is
     */
    public function award(string $event, int $points, string $author, string $reason, Role ...$roles): ExperienceAward
    {
        $attended = $this->register->attended(...([] === $roles ? [Role::Player] : $roles));

        if ([] === $attended) {
            throw AwardRefused::nobodyAttended($event);
        }

        return ExperienceAward::of(
            $event,
            $points,
            $author,
            $reason,
            $this->clock->now(),
            array_map(static fn (Presence $presence): string => $presence->participant->participantId, $attended),
        );
    }
}
