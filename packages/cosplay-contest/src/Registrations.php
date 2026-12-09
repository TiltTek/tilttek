<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

use DateTimeImmutable;
use Tilttek\CosplayContest\Exception\CosplayContestExceptionInterface;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\Exception\RegistrationRefused;
use Tilttek\CosplayContest\Exception\UnknownEntry;

/**
 * The entries of a contest, in the order they registered, each registered or waitlisted. A division with a capacity
 * waitlists the entries past it; an entry withdrawn gives its place to the first one waiting in its division. It is
 * immutable: `register()` and `withdraw()` give new registrations.
 */
final readonly class Registrations
{
    public const int MAX_ENTRIES = 5_000;

    /**
     * @param array<string, Entry>  $entries  by identifier, in the order they registered
     * @param array<string, Status> $statuses by identifier
     * @param array<string, int>    $people   the number of entries each person is part of
     * @param array<string, int>    $places   the number of registered entries of each division
     */
    private function __construct(
        public Contest $contest,
        private array $entries,
        private array $statuses,
        private array $people,
        private array $places,
    ) {
    }

    /**
     * The registrations of a contest, before its first entry.
     */
    public static function of(Contest $contest): self
    {
        return new self($contest, [], [], [], self::noPlaces($contest));
    }

    /**
     * Restores registrations as a stored form keeps them, without the registration window: every entry in the order
     * it registered, with its status. A refusal names the place of the entry, as `entries[3]`.
     *
     * @param list<array{Entry, Status}> $entries
     *
     * @throws InvalidCosplayContest when an entry is out of its contest's rules, or a division holds more registered
     *                               entries than its capacity
     */
    public static function restore(Contest $contest, array $entries): self
    {
        $admitted = [];
        $statuses = [];
        $people = [];
        $places = self::noPlaces($contest);

        foreach ($entries as $index => [$entry, $status]) {
            try {
                self::admit($contest, $admitted, $statuses, $people, $places, $entry, $status);
            } catch (CosplayContestExceptionInterface $refused) {
                throw InvalidCosplayContest::at(\sprintf('entries[%d]', $index), $refused->getMessage());
            }
        }

        return new self($contest, $admitted, $statuses, $people, $places);
    }

    /**
     * Registers an entry at this instant: registered while its division has room, waitlisted once it is full.
     *
     * @throws RegistrationRefused   when registration is not open at this instant, the entry is already registered, or a
     *                               contestant is already part of as many entries as the contest allows
     * @throws UnknownEntry          when the contest has no division of the entry
     * @throws InvalidCosplayContest when the entry asks more seconds on stage than its division gives, or the contest
     *                               holds the most entries it may
     */
    public function register(Entry $entry, DateTimeImmutable $now): self
    {
        if (!$this->contest->isOpenAt($now)) {
            throw RegistrationRefused::because(\sprintf('The registrations of contest "%s" are open from %s to %s.', $this->contest->id, $this->contest->opens->format(\DATE_ATOM), $this->contest->closes->format(\DATE_ATOM)));
        }

        $division = $this->contest->division($entry->division);
        $full = null !== $division->capacity && $this->places[$division->id] >= $division->capacity;

        return $this->add($entry, $full ? Status::Waitlisted : Status::Registered);
    }

    /**
     * Withdraws an entry; the first entry waiting in its division takes its place when it was registered.
     *
     * @throws UnknownEntry when the contest holds no such entry
     */
    public function withdraw(string $id): self
    {
        $entry = $this->entry($id);
        $entries = $this->entries;
        $statuses = $this->statuses;
        $people = $this->people;
        unset($entries[$id], $statuses[$id]);

        foreach ($entry->contestants as $person) {
            --$people[$person];
        }

        $places = $this->places;

        if (Status::Registered === $this->statuses[$id]) {
            $next = array_find($entries, static fn (Entry $other): bool => $other->division === $entry->division && Status::Waitlisted === $statuses[$other->id]);

            if (null === $next) {
                --$places[$entry->division];
            } else {
                $statuses[$next->id] = Status::Registered;
            }
        }

        return new self($this->contest, $entries, $statuses, $people, $places);
    }

    /**
     * @throws UnknownEntry when the contest holds no such entry
     */
    public function entry(string $id): Entry
    {
        return $this->entries[$id] ?? throw UnknownEntry::named($this->contest->id, $id);
    }

    /**
     * @throws UnknownEntry when the contest holds no such entry
     */
    public function statusOf(string $id): Status
    {
        return $this->statuses[$id] ?? throw UnknownEntry::named($this->contest->id, $id);
    }

    public function has(string $id): bool
    {
        return isset($this->entries[$id]);
    }

    /**
     * Every entry, registered or waitlisted, in the order they registered.
     *
     * @return list<Entry>
     */
    public function all(): array
    {
        return array_values($this->entries);
    }

    /**
     * The registered entries, of one division or of all, in the order they registered.
     *
     * @return list<Entry>
     */
    public function registered(?string $division = null): array
    {
        return $this->withStatus(Status::Registered, $division);
    }

    /**
     * The entries waiting for a place, of one division or of all, first come first.
     *
     * @return list<Entry>
     */
    public function waitlist(?string $division = null): array
    {
        return $this->withStatus(Status::Waitlisted, $division);
    }

    /**
     * The entries a person is part of, registered or waitlisted.
     *
     * @return list<Entry>
     */
    public function entriesOf(string $person): array
    {
        return array_values(array_filter($this->entries, static fn (Entry $entry): bool => $entry->hasContestant($person)));
    }

    /**
     * @throws RegistrationRefused|UnknownEntry|InvalidCosplayContest
     */
    private function add(Entry $entry, Status $status): self
    {
        $entries = $this->entries;
        $statuses = $this->statuses;
        $people = $this->people;
        $places = $this->places;
        self::admit($this->contest, $entries, $statuses, $people, $places, $entry, $status);

        return new self($this->contest, $entries, $statuses, $people, $places);
    }

    /**
     * Checks an entry against the rules of its contest and the entries already in, then adds it.
     *
     * @param array<string, Entry>  $entries
     * @param array<string, Status> $statuses
     * @param array<string, int>    $people
     * @param array<string, int>    $places
     *
     * @throws RegistrationRefused|UnknownEntry|InvalidCosplayContest
     */
    private static function admit(Contest $contest, array &$entries, array &$statuses, array &$people, array &$places, Entry $entry, Status $status): void
    {
        if (isset($entries[$entry->id])) {
            throw RegistrationRefused::because(\sprintf('Contest "%s" already holds the entry "%s".', $contest->id, $entry->id));
        }

        if (\count($entries) >= self::MAX_ENTRIES) {
            throw InvalidCosplayContest::because(\sprintf('Contest "%s" holds %d entries at most.', $contest->id, self::MAX_ENTRIES));
        }

        $division = $contest->division($entry->division);

        if ($entry->stageSeconds > $division->maxStageSeconds) {
            throw InvalidCosplayContest::because(\sprintf('Entry "%s" asks %d seconds on stage; division "%s" gives %d at most.', $entry->id, $entry->stageSeconds, $division->id, $division->maxStageSeconds));
        }

        $registered = $places[$division->id];

        if (Status::Registered === $status && null !== $division->capacity && $registered >= $division->capacity) {
            throw InvalidCosplayContest::because(\sprintf('Division "%s" registers %d entries at most.', $division->id, $division->capacity));
        }

        foreach ($entry->contestants as $person) {
            if (isset($people[$person]) && $people[$person] >= $contest->entriesPerPerson) {
                throw RegistrationRefused::because(\sprintf('Contestant "%s" is already part of %d entries of contest "%s", the most it allows.', $person, $contest->entriesPerPerson, $contest->id));
            }
        }

        foreach ($entry->contestants as $person) {
            $people[$person] = ($people[$person] ?? 0) + 1;
        }

        if (Status::Registered === $status) {
            $places[$division->id] = $registered + 1;
        }

        $entries[$entry->id] = $entry;
        $statuses[$entry->id] = $status;
    }

    /**
     * No registered entry yet in any division of the contest.
     *
     * @return array<string, int>
     */
    private static function noPlaces(Contest $contest): array
    {
        $places = [];

        foreach ($contest->divisions as $division) {
            $places[$division->id] = 0;
        }

        return $places;
    }

    /**
     * @return list<Entry>
     */
    private function withStatus(Status $status, ?string $division): array
    {
        $entries = [];

        foreach ($this->entries as $id => $entry) {
            if ($status === $this->statuses[$id] && (null === $division || $entry->division === $division)) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }
}
