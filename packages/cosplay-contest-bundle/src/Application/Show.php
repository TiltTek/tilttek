<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application;

use Tilttek\CosplayContest\Award;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContest\RunningOrder;
use Tilttek\CosplayContest\Status;

/**
 * Everything kept of a contest but the votes of the public: its registrations, its timetable, its running order, its
 * jury and its awards. It is immutable: each change gives a new one.
 */
final readonly class Show
{
    public Contest $contest;

    /**
     * @param array<string, string>                       $registrants who registered each entry, by entry
     * @param array<array-key, list<string>>              $judges      the judges, by division
     * @param array<string, array<array-key, ScoreSheet>> $scores      by entry, then by judge
     * @param array<string, list<string>>                 $recusals    the judges who will not score it, by entry
     * @param list<Award>|null                            $awards      null until they are announced
     * @param list<string>                                $unconfirmed the entries whose guardian agrees to the photos, says who registered them, and that the team has not confirmed
     */
    public function __construct(
        public Registrations $registrations,
        public Timetable $timetable = new Timetable(),
        public bool $published = false,
        public bool $bestInShow = true,
        public array $registrants = [],
        public array $judges = [],
        public array $scores = [],
        public array $recusals = [],
        public ?string $seed = null,
        public ?RunningOrder $order = null,
        public bool $orderPublished = false,
        public ?array $awards = null,
        public array $unconfirmed = [],
    ) {
        $this->contest = $registrations->contest;
    }

    /**
     * The same contest with other registrations: what was kept of the entries gone is dropped, and they leave the
     * running order.
     *
     * @param array<string, string> $registrants
     */
    public function withRegistrations(Registrations $registrations, array $registrants): self
    {
        $isIn = static fn (string $entry): bool => $registrations->has($entry);
        $order = null;

        if ($this->order instanceof RunningOrder) {
            $ids = array_filter($this->order->ids(), static fn (string $id): bool => $registrations->has($id) && Status::Registered === $registrations->statusOf($id));
            $order = RunningOrder::of($registrations, array_values($ids), $this->order->breakSeconds);
        }

        return new self(
            $registrations,
            $this->timetable,
            $this->published,
            $this->bestInShow,
            array_filter($registrants, $isIn, \ARRAY_FILTER_USE_KEY),
            array_intersect_key($this->judges, array_flip(array_map(static fn (Division $division): string => $division->id, $registrations->contest->divisions))),
            array_filter($this->scores, $isIn, \ARRAY_FILTER_USE_KEY),
            array_filter($this->recusals, $isIn, \ARRAY_FILTER_USE_KEY),
            $this->seed,
            $order,
            $this->orderPublished,
            $this->awards,
            array_values(array_filter($this->unconfirmed, $isIn)),
        );
    }

    public function withSettings(Registrations $registrations, Timetable $timetable, bool $published, bool $bestInShow): self
    {
        $show = $this->withRegistrations($registrations, $this->registrants);

        return new self($registrations, $timetable, $published, $bestInShow, $show->registrants, $show->judges, $show->scores, $show->recusals, $show->seed, $show->order, $show->orderPublished, $show->awards, $show->unconfirmed);
    }

    public function withOrder(?string $seed, ?RunningOrder $order, bool $published): self
    {
        return new self($this->registrations, $this->timetable, $this->published, $this->bestInShow, $this->registrants, $this->judges, $this->scores, $this->recusals, $seed, $order, $published, $this->awards, $this->unconfirmed);
    }

    /**
     * @param array<array-key, list<string>>              $judges
     * @param array<string, array<array-key, ScoreSheet>> $scores
     * @param array<string, list<string>>                 $recusals
     */
    public function withJury(array $judges, array $scores, array $recusals): self
    {
        return new self($this->registrations, $this->timetable, $this->published, $this->bestInShow, $this->registrants, $judges, $scores, $recusals, $this->seed, $this->order, $this->orderPublished, $this->awards, $this->unconfirmed);
    }

    /**
     * @param list<Award>|null $awards
     */
    public function withAwards(?array $awards): self
    {
        return new self($this->registrations, $this->timetable, $this->published, $this->bestInShow, $this->registrants, $this->judges, $this->scores, $this->recusals, $this->seed, $this->order, $this->orderPublished, $awards, $this->unconfirmed);
    }

    /**
     * Says whether the team has still to confirm that the guardian of a minor of the entry agrees to its photos.
     */
    public function withUnconfirmed(string $entry, bool $isUnconfirmed): self
    {
        $unconfirmed = array_values(array_filter($this->unconfirmed, static fn (string $other): bool => $other !== $entry));

        if ($isUnconfirmed) {
            $unconfirmed[] = $entry;
            sort($unconfirmed);
        }

        return new self($this->registrations, $this->timetable, $this->published, $this->bestInShow, $this->registrants, $this->judges, $this->scores, $this->recusals, $this->seed, $this->order, $this->orderPublished, $this->awards, $unconfirmed);
    }

    public function isUnconfirmed(string $entry): bool
    {
        return \in_array($entry, $this->unconfirmed, true);
    }

    /**
     * Whether the member may see an entry beyond what the running order shows, and withdraw it.
     */
    public function isOf(Entry $entry, string $member): bool
    {
        return $entry->hasContestant($member) || $this->isRegistrant($entry->id, $member);
    }

    public function isRegistrant(string $entry, string $member): bool
    {
        return $member === ($this->registrants[$entry] ?? null);
    }

    public function isJudge(string $division, string $member): bool
    {
        return \in_array($member, $this->judges[$division] ?? [], true);
    }

    /**
     * The registered entries the running order leaves out: those promoted since it was drawn, or scratched.
     *
     * @return list<Entry>
     */
    public function offStage(): array
    {
        $ids = $this->order?->ids() ?? [];

        return array_values(array_filter($this->registrations->registered(), static fn (Entry $entry): bool => !\in_array($entry->id, $ids, true)));
    }

    /**
     * The registrations of a contest whose rules or entries changed: the entries keep their order, and those waiting take
     * the places left.
     *
     * @param list<Entry> $entries
     *
     * @throws InvalidCosplayContest when an entry no longer fits the rules
     */
    public function rebuilt(Contest $contest, array $entries): Registrations
    {
        $rows = [];
        $places = [];

        foreach ($contest->divisions as $division) {
            $places[$division->id] = $division->capacity ?? \PHP_INT_MAX;
        }

        foreach ($entries as $entry) {
            if (isset($places[$entry->division]) && Status::Registered === $this->registrations->statusOf($entry->id)) {
                --$places[$entry->division];
            }
        }

        foreach ($entries as $entry) {
            $status = $this->registrations->statusOf($entry->id);

            if (Status::Waitlisted === $status && isset($places[$entry->division]) && $places[$entry->division] > 0) {
                --$places[$entry->division];
                $status = Status::Registered;
            }

            $rows[] = [$entry, $status];
        }

        return Registrations::restore($contest, $rows);
    }
}
