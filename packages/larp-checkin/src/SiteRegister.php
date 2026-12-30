<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin;

use DateTimeImmutable;
use Phil\Checkin\Attendance;
use Phil\Checkin\Contract\CheckInLedger;
use Tilttek\LarpCheckin\Contract\Roster;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;

/**
 * Who is on the site and who came, read from the ledger of `phil/checkin` for the participants of the roster: the
 * safety list of those still inside when the game ends or the weather turns, and the attendance an award reads. It
 * asks the ledger by batches, never one participant at a time, and keeps nothing between two calls. A participant
 * who left without being scanned out stays on the list, and so does one whose presence is to verify: the team goes and
 * looks rather than guesses.
 *
 * The ledger keeps one attendance per credential, whatever the game. A site that keeps the same credentials from one
 * game to the next gives the instant its gates open: what the gates saw before belongs to an earlier game.
 */
final readonly class SiteRegister
{
    /** The most participants a roster holds. */
    public const int MAX_PARTICIPANTS = 20_000;

    /** How many credentials the ledger is asked about at once. */
    public const int BATCH = 500;

    /**
     * @param ?DateTimeImmutable $opensAt the instant the gates of this game open, null when no credential served before
     */
    public function __construct(
        private CheckInLedger $ledger,
        private Roster $roster,
        private ?DateTimeImmutable $opensAt = null,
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
                $presences[] = $this->presence($participant, $attendance);
            }
        }

        return $presences;
    }

    /**
     * A participant whose last entry is of an earlier game did not come in to this one. The ledger may still have them
     * inside, for want of an exit scanned then, and their entry refused at the gate, or their exit, now: they are to
     * verify, since they may be on the site.
     */
    private function presence(Participant $participant, Attendance $attendance): Presence
    {
        if (!$this->opensAt instanceof DateTimeImmutable || $this->isOfThisGame($attendance->lastEntryAt)) {
            return new Presence($participant, $attendance->entries, $attendance->inside, $attendance->lastEntryAt, $attendance->toVerify);
        }

        $seen = array_any([$attendance->lastExitAt, $attendance->turnedAwayAt, $attendance->exitRefusedAt], $this->isOfThisGame(...));

        return new Presence($participant, 0, false, null, $seen && ($attendance->inside || $attendance->toVerify));
    }

    private function isOfThisGame(?DateTimeImmutable $at): bool
    {
        return $at instanceof DateTimeImmutable && $at >= $this->opensAt;
    }
}
