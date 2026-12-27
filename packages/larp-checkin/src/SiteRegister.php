<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin;

use Phil\Checkin\Attendance;
use Phil\Checkin\Contract\CheckInLedger;
use Tilttek\LarpCheckin\Contract\Roster;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;
use Tilttek\LarpCheckin\Internal\Doubt;

/**
 * Who is on the site and who came, read from the ledger of `phil/checkin` for the participants of the roster: the
 * safety list of those still inside when the game ends or the weather turns, and the attendance an award reads. It
 * asks the ledger by batches, never one participant at a time, and keeps nothing between two calls. A participant
 * who left without being scanned out stays on the list, and so does one whose presence is to verify: the team goes and
 * looks rather than guesses.
 */
final readonly class SiteRegister
{
    /** The most participants a roster holds. */
    public const int MAX_PARTICIPANTS = 20_000;

    /** How many credentials the ledger is asked about at once. */
    public const int BATCH = 500;

    public function __construct(
        private CheckInLedger $ledger,
        private Roster $roster,
    ) {
    }

    /**
     * The participants still inside, and those whose presence is to verify, in the order of the roster.
     *
     * @return list<Presence>
     *
     * @throws InvalidLarpCheckin when the roster holds more than {@see self::MAX_PARTICIPANTS} participants, or a credential twice
     */
    public function onSite(): array
    {
        return array_values(array_filter($this->presences(), static fn (Presence $presence): bool => $presence->mayBeOnSite()));
    }

    /**
     * The participants who came in at least once, of the roles asked, in the order of the roster.
     *
     * @return list<Presence>
     *
     * @throws InvalidLarpCheckin when the roster holds more than {@see self::MAX_PARTICIPANTS} participants, or a credential twice
     */
    public function attended(Role ...$roles): array
    {
        return array_values(array_filter(
            $this->presences(),
            static fn (Presence $presence): bool => $presence->entries > 0 && ([] === $roles || \in_array($presence->participant->role, $roles, true)),
        ));
    }

    /**
     * Every participant of the roster as the gates saw them, in the order of the roster.
     *
     * @return list<Presence>
     *
     * @throws InvalidLarpCheckin when the roster holds more than {@see self::MAX_PARTICIPANTS} participants, or a credential twice
     */
    public function presences(): array
    {
        $participants = [];

        foreach ($this->roster->all() as $participant) {
            if (isset($participants[$participant->credentialId])) {
                throw InvalidLarpCheckin::because(\sprintf('The roster holds the credential "%s" twice.', $participant->credentialId));
            }

            if (\count($participants) >= self::MAX_PARTICIPANTS) {
                throw InvalidLarpCheckin::because(\sprintf('A roster holds %d participants at most.', self::MAX_PARTICIPANTS));
            }

            $participants[$participant->credentialId] = $participant;
        }

        $presences = [];

        foreach (array_chunk($participants, self::BATCH) as $batch) {
            $attendances = $this->ledger->attendances(array_map(static fn (Participant $participant): string => $participant->credentialId, $batch));

            foreach ($batch as $participant) {
                $attendance = $attendances[$participant->credentialId] ?? Attendance::none();
                $presences[] = new Presence($participant, $attendance->entries, $attendance->inside, $attendance->lastEntryAt, Doubt::about($attendance));
            }
        }

        return $presences;
    }
}
