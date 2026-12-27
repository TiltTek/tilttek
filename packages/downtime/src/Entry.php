<?php

declare(strict_types=1);

namespace Tilttek\Downtime;

use Tilttek\Downtime\Exception\DowntimeRefused;
use Tilttek\Downtime\Exception\InvalidDowntime;
use Tilttek\Downtime\Internal\Identifier;

/**
 * One activity a character undertakes between sessions, as written in its log: who chose it, the activity as the rules
 * declared it then, the days spent on it, the roll and the outcome it ended with, and where it stands. The activity is
 * kept whole, so that rules changed later never change an entry. It is checked as a whole, and each change returns a
 * new value.
 *
 * A shared project is an entry several characters work on: it stands in the queue of each, and keeps the days each spent,
 * whose sum is its progress. As one entry at one version, two changes made at once never lose nor count twice a day.
 */
final readonly class Entry
{
    /** The bounds of a roll, either way. */
    public const int MAX_ROLL = 1_000_000;

    /** The most characters of a shared project, those who left included. */
    public const int MAX_CONTRIBUTORS = 20;

    /**
     * @param string             $id            the entry's identifier
     * @param string             $campaign      the identifier of its campaign
     * @param string             $character     the identifier of the character
     * @param string             $chosenBy      the identifier of the member who chose it
     * @param string             $system        the identifier of the game system whose rules declare the activity
     * @param Activity           $activity      the activity as the rules declared it when it was chosen
     * @param int                $progress      the days spent, 0 to the days of the activity: fewer while queued, all of them once
     *                                          awaiting a roll, resolved or confirmed
     * @param int|null           $roll          the total rolled, `-MAX_ROLL` to `MAX_ROLL`, for a rolled activity with an outcome
     * @param string|null        $outcome       the key of an outcome of the activity: required once resolved or confirmed
     * @param int                $version       0 for an entry not kept yet; the store raises it at each write
     * @param list<Contribution> $contributions for a shared project, the part of each character, its first one still active and
     *                                          first; none for the entry of one character
     *
     * @throws InvalidDowntime when a value is out of its shape or its bounds, or the values do not agree with the stage
     */
    public function __construct(
        public string $id,
        public string $campaign,
        public string $character,
        public string $chosenBy,
        public string $system,
        public Activity $activity,
        public Stage $stage = Stage::Queued,
        public int $progress = 0,
        public ?int $roll = null,
        public ?string $outcome = null,
        public int $version = 0,
        public array $contributions = [],
    ) {
        Identifier::check($id, 'an entry');
        Identifier::check($campaign, 'a campaign');
        Identifier::check($character, 'a character');
        Identifier::check($chosenBy, 'a member');
        Identifier::check($system, 'a system');

        if ($version < 0) {
            throw InvalidDowntime::because('The version of an entry is 0 or more.');
        }

        $this->checkProgress();
        $this->checkContributions();
        $this->checkOutcome();
    }

    /**
     * The days still to spend.
     */
    public function remaining(): int
    {
        return $this->activity->days - $this->progress;
    }

    public function isShared(): bool
    {
        return [] !== $this->contributions;
    }

    /**
     * The characters working on the entry, the first being the one it was chosen for, then in the order they joined.
     *
     * @return list<string>
     */
    public function contributors(): array
    {
        if (!$this->isShared()) {
            return [$this->character];
        }

        return array_column(array_filter($this->contributions, static fn (Contribution $contribution): bool => $contribution->active), 'character');
    }

    /**
     * The days the character spent on the entry, 0 when it never worked on it.
     */
    public function spentBy(string $character): int
    {
        if (!$this->isShared()) {
            return $character === $this->character ? $this->progress : 0;
        }

        return $this->contribution($character)->days ?? 0;
    }

    /**
     * Whether the entry stands in the log of the character: its own, or a project it joined, left since or not.
     */
    public function concerns(string $character): bool
    {
        return $character === $this->character || $this->contribution($character) instanceof Contribution;
    }

    /**
     * What the activity costs over its days, by resource.
     *
     * @return array<string, int>
     */
    public function costs(): array
    {
        return $this->activity->totals();
    }

    /**
     * The outcome the entry ended with, or null before it is resolved.
     */
    public function result(): ?Outcome
    {
        return null === $this->outcome ? null : $this->activity->outcome($this->outcome);
    }

    /**
     * The shared project with one more character working on it, or one who left back at work.
     *
     * @throws DowntimeRefused when the entry is not a shared project, is not queued, has the character at work already,
     *                         or has as many characters as allowed
     * @throws InvalidDowntime when the identifier is not one
     */
    public function joinedBy(string $character): self
    {
        $this->expect($this->isShared(), 'Only a shared project is joined.');
        $this->expect(Stage::Queued === $this->stage, 'Only a queued project is joined.');
        $this->expect(!\in_array($character, $this->contributors(), true), \sprintf('The character %s works on the project already.', $character));

        if ($this->contribution($character) instanceof Contribution) {
            return $this->withContribution(new Contribution($character, $this->spentBy($character)));
        }

        $this->expect(\count($this->contributions) < self::MAX_CONTRIBUTORS, \sprintf('A project has at most %d characters.', self::MAX_CONTRIBUTORS));

        return $this->with($this->stage, $this->progress, null, null, [...$this->contributions, new Contribution($character)]);
    }

    /**
     * The shared project without the character at work; the days it spent stay.
     *
     * @throws DowntimeRefused when the entry is not queued, the character does not work on it, or is the one it was
     *                         chosen for
     */
    public function leftBy(string $character): self
    {
        $this->expect(Stage::Queued === $this->stage, 'Only a queued project is left.');
        $this->expect($character !== $this->character, 'The character a project was chosen for does not leave it: it is cancelled instead.');
        $this->expect(\in_array($character, $this->contributors(), true), \sprintf('The character %s does not work on the project.', $character));

        return $this->withContribution(new Contribution($character, $this->spentBy($character), false));
    }

    /**
     * The entry with up to so many more days spent by its character: once all of them are, it awaits its roll.
     *
     * @param int $days 1 or more; the days beyond those remaining are not spent
     *
     * @throws DowntimeRefused when the entry is not queued
     * @throws InvalidDowntime when the days are below 1
     */
    public function advancedBy(int $days): self
    {
        return $this->advancedWith([$this->character => $days]);
    }

    /**
     * The entry with up to so many more days spent by each of its characters. They work side by side, a day each in
     * turn, until none has a day left or the activity needs no more.
     *
     * @param array<string, int> $days the days each character has, by its identifier; those of a character not at work
     *                                 are not spent
     *
     * @throws DowntimeRefused when the entry is not queued
     * @throws InvalidDowntime when no character at work has a day
     */
    public function advancedWith(array $days): self
    {
        $this->expect(Stage::Queued === $this->stage, 'Only a queued entry advances.');

        $left = array_filter(array_intersect_key($days, array_flip($this->contributors())), static fn (int $has): bool => $has > 0);

        if ([] === $left) {
            throw InvalidDowntime::because('An entry advances by 1 day or more.');
        }

        $spent = [];
        $remaining = $this->remaining();

        while ($remaining > 0 && [] !== $left) {
            foreach ($this->contributors() as $character) {
                if ($remaining > 0 && isset($left[$character])) {
                    $spent[$character] = ($spent[$character] ?? 0) + 1;
                    --$remaining;
                    --$left[$character];
                }
            }

            $left = array_filter($left, static fn (int $has): bool => $has > 0);
        }

        $contributions = array_map(
            static fn (Contribution $held): Contribution => new Contribution($held->character, $held->days + ($spent[$held->character] ?? 0), $held->active),
            $this->contributions,
        );

        return $this->with(0 === $remaining ? Stage::AwaitingRoll : Stage::Queued, $this->activity->days - $remaining, null, null, $contributions);
    }

    /**
     * The entry ended with an outcome, and the total rolled for it when it was rolled.
     *
     * @throws DowntimeRefused when the entry does not await its roll
     * @throws InvalidDowntime when the outcome is not one of the activity, or the roll is out of its bounds
     */
    public function resolved(string $outcome, ?int $roll): self
    {
        $this->expect(Stage::AwaitingRoll === $this->stage, 'Only an entry awaiting its roll is resolved.');

        return $this->with(Stage::Resolved, $this->progress, $roll, $outcome);
    }

    /**
     * The entry confirmed by the game master, with its outcome or the one they choose instead.
     *
     * @throws DowntimeRefused when the entry is neither resolved nor, with an outcome chosen, awaiting its roll
     * @throws InvalidDowntime when the outcome is not one of the activity
     */
    public function confirmed(?string $outcome = null): self
    {
        $this->expect(Stage::Resolved === $this->stage || (null !== $outcome && Stage::AwaitingRoll === $this->stage), 'Only a resolved entry, or one awaiting its roll with an outcome chosen, is confirmed.');

        return $this->with(Stage::Confirmed, $this->progress, $this->roll, $outcome ?? $this->outcome);
    }

    /**
     * The entry cancelled, with the days spent, the roll and the outcome it had.
     *
     * @throws DowntimeRefused when it is confirmed or cancelled already
     */
    public function cancelled(): self
    {
        $this->expect($this->stage->isOpen(), 'A confirmed or cancelled entry stays as it is.');

        return $this->with(Stage::Cancelled, $this->progress, $this->roll, $this->outcome);
    }

    /**
     * @throws InvalidDowntime when the version is below 0
     */
    public function withVersion(int $version): self
    {
        return new self($this->id, $this->campaign, $this->character, $this->chosenBy, $this->system, $this->activity, $this->stage, $this->progress, $this->roll, $this->outcome, $version, $this->contributions);
    }

    private function contribution(string $character): ?Contribution
    {
        return array_find($this->contributions, static fn (Contribution $contribution): bool => $contribution->character === $character);
    }

    private function withContribution(Contribution $changed): self
    {
        return $this->with($this->stage, $this->progress, null, null, array_map(
            static fn (Contribution $held): Contribution => $held->character === $changed->character ? $changed : $held,
            $this->contributions,
        ));
    }

    /**
     * @param list<Contribution>|null $contributions null to keep them
     */
    private function with(Stage $stage, int $progress, ?int $roll, ?string $outcome, ?array $contributions = null): self
    {
        return new self($this->id, $this->campaign, $this->character, $this->chosenBy, $this->system, $this->activity, $stage, $progress, $roll, $outcome, $this->version, $contributions ?? $this->contributions);
    }

    /**
     * @throws DowntimeRefused
     */
    private function expect(bool $allowed, string $reason): void
    {
        if (!$allowed) {
            throw DowntimeRefused::because(\sprintf('%s The entry %s is %s.', $reason, $this->id, $this->stage->value));
        }
    }

    /**
     * @throws InvalidDowntime
     */
    private function checkProgress(): void
    {
        $days = $this->activity->days;

        if ($this->progress < 0 || $this->progress > $days) {
            throw InvalidDowntime::because(\sprintf('The days spent on the entry %s are 0 to %d.', $this->id, $days));
        }

        if (Stage::Queued === $this->stage && $this->progress === $days) {
            throw InvalidDowntime::because(\sprintf('A queued entry has days still to spend: %s has none.', $this->id));
        }

        if (Stage::Queued !== $this->stage && Stage::Cancelled !== $this->stage && $this->progress !== $days) {
            throw InvalidDowntime::because(\sprintf('An entry awaiting its roll, resolved or confirmed has spent all its days: %s has not.', $this->id));
        }
    }

    /**
     * @throws InvalidDowntime
     */
    private function checkContributions(): void
    {
        if (!$this->isShared()) {
            return;
        }

        if (\count($this->contributions) > self::MAX_CONTRIBUTORS) {
            throw InvalidDowntime::because(\sprintf('A project has at most %d characters.', self::MAX_CONTRIBUTORS));
        }

        $first = $this->contributions[0];

        if ($first->character !== $this->character || !$first->active) {
            throw InvalidDowntime::because(\sprintf('The first character of a project is the one it was chosen for, still at work: %s has another.', $this->id));
        }

        $twice = Identifier::twice(array_column($this->contributions, 'character'));

        if (null !== $twice) {
            throw InvalidDowntime::because(\sprintf('The character %s comes twice in the project %s.', $twice, $this->id));
        }

        if (array_sum(array_column($this->contributions, 'days')) !== $this->progress) {
            throw InvalidDowntime::because(\sprintf('The days spent on the project %s are those of its characters.', $this->id));
        }
    }

    /**
     * @throws InvalidDowntime
     */
    private function checkOutcome(): void
    {
        if (null === $this->outcome) {
            if (Stage::Resolved === $this->stage || Stage::Confirmed === $this->stage) {
                throw InvalidDowntime::because(\sprintf('A resolved or confirmed entry has an outcome: %s has none.', $this->id));
            }

            if (null !== $this->roll) {
                throw InvalidDowntime::because(\sprintf('An entry has a roll only with its outcome: %s has none.', $this->id));
            }

            return;
        }

        if (Stage::Queued === $this->stage || Stage::AwaitingRoll === $this->stage) {
            throw InvalidDowntime::because(\sprintf('A queued entry, or one awaiting its roll, has no outcome yet: %s has one.', $this->id));
        }

        if (!$this->activity->outcome($this->outcome) instanceof Outcome) {
            throw InvalidDowntime::because(\sprintf('The activity %s has no outcome %s.', $this->activity->key, $this->outcome));
        }

        if (null === $this->roll) {
            return;
        }

        if (!$this->activity->resolution->isRolled()) {
            throw InvalidDowntime::because(\sprintf('Only a rolled activity has a roll: %s is not rolled.', $this->activity->key));
        }

        if ($this->roll < -self::MAX_ROLL || $this->roll > self::MAX_ROLL) {
            throw InvalidDowntime::because(\sprintf('A roll is -%1$d to %1$d.', self::MAX_ROLL));
        }
    }
}
