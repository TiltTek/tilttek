<?php

declare(strict_types=1);

namespace Tilttek\CheckInRewards;

use Phil\Resource\ResourceReference;
use Tilttek\CheckInRewards\Exception\InvalidCriterion;

/**
 * An attendance rule the application declares, written as `tilttek/badges` and `tilttek/quests` read their criteria:
 * a number of admissions, or of the different values they hold —
 * sessions, days, places, weeks —, with the facts their context must hold. The library hands out no badge and
 * opens no quest; the application puts the criterion in the badge or the quest it defines.
 *
 * ```php
 * $catalog->add('con-passport', new CriterionReader()->read(AttendanceCriterion::sessions(5, $event)->toBadgeCriterion()));
 * $quest = $reader->read(['steps' => [AttendanceCriterion::everyDay($event, 3)->toQuestStep('every-day')]]);
 * ```
 *
 * A series of weeks counts the weeks a member came, not weeks in a row: a week missed takes nothing away.
 */
final readonly class AttendanceCriterion
{
    public const int MAX = 1_000_000_000;

    public string $verb;

    /**
     * @param array<string, string> $context
     * @param list<string>          $by      what tells two admissions apart, as `tilttek/badges` and `tilttek/quests`
     *                                       read it; none to count the admissions themselves
     */
    private function __construct(
        public array $context,
        public array $by,
        public int $count,
    ) {
        if ($count < 1 || $count > self::MAX) {
            throw InvalidCriterion::because(\sprintf('An attendance criterion counts 1 to %d; this one counts %d.', self::MAX, $count));
        }

        // Every admission, never the first times: each keeps its own moment, so the order the scans arrive in is nothing
        // to a period.
        $this->verb = AttendanceVerbs::RECORDED;
    }

    /**
     * Distinct sessions, tables or stands a member was admitted to — of the event, for the passport of a convention.
     */
    public static function sessions(int $sessions, ?ResourceReference $event = null): self
    {
        return new self(self::of($event), ['?event', '@object'], $sessions);
    }

    /**
     * Days of the event a member was admitted on; with the number of days of the event, every day of it.
     */
    public static function everyDay(ResourceReference $event, int $days): self
    {
        return new self(self::of($event), ['day'], $days);
    }

    /**
     * Distinct places a member was admitted at — tables, rooms, stands discovered —, of the event when one is given.
     * Without one, a place bears the same code at every event: two different rooms take two codes.
     */
    public static function distinctPlaces(int $places, ?ResourceReference $event = null): self
    {
        return new self(self::of($event), ['place'], $places);
    }

    /**
     * One place discovered: a member admitted at least once at it, of the event when one is given.
     */
    public static function place(string $place, ?ResourceReference $event = null): self
    {
        if (!Presence::fits($place)) {
            throw InvalidCriterion::because(\sprintf('A place is 1 to %d bytes; this one is %d.', Presence::MAX_CODE_LENGTH, \strlen($place)));
        }

        return new self([...self::of($event), 'place' => $place], [], 1);
    }

    /**
     * Weeks a member came, whether in a row or not: a week missed breaks nothing, the series resumes where it was.
     */
    public static function weeks(int $weeks): self
    {
        return new self([], ['week:day'], $weeks);
    }

    /**
     * The criterion as `tilttek/badges` reads it, with its `CriterionReader`.
     *
     * @return array{count: array{verbs: list<string>, context: array<string, string>, times: int}}|array{distinct: array{verbs: list<string>, context: array<string, string>, by: list<string>, times: int}}
     */
    public function toBadgeCriterion(): array
    {
        return [] === $this->by
            ? ['count' => ['verbs' => [$this->verb], 'context' => $this->context, 'times' => $this->count]]
            : ['distinct' => ['verbs' => [$this->verb], 'context' => $this->context, 'by' => $this->by, 'times' => $this->count]];
    }

    /**
     * The criterion as a step of `tilttek/quests`, as its `QuestReader` reads it.
     *
     * @return array{code: string, verbs: list<string>, context: array<string, string>, count: int, distinct?: list<string>}
     */
    public function toQuestStep(string $code): array
    {
        return ['code' => $code, 'verbs' => [$this->verb], 'context' => $this->context, 'count' => $this->count, ...([] === $this->by ? [] : ['distinct' => $this->by])];
    }

    /**
     * @return array<string, string>
     */
    private static function of(?ResourceReference $event): array
    {
        if (!$event instanceof ResourceReference) {
            return [];
        }

        if (!Presence::fits($event->toString())) {
            throw InvalidCriterion::because(\sprintf('The reference of an event is at most %d bytes; "%s" is %d.', Presence::MAX_CODE_LENGTH, $event->toString(), \strlen($event->toString())));
        }

        return ['event' => $event->toString()];
    }
}
