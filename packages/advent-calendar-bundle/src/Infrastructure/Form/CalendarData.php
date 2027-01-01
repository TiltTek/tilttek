<?php

declare(strict_types=1);

namespace Tilttek\AdventCalendarBundle\Infrastructure\Form;

use LogicException;
use Tilttek\AdventCalendar\PolicyKind;
use Tilttek\AdventCalendarBundle\Domain\Model\CalendarRecord;

/**
 * The fields `CalendarType` edits, apart from the record the ORM follows: a refused form leaves no trace on it, and
 * nothing for a later `flush()` of the request to save.
 */
final class CalendarData
{
    /**
     * @param array<int, array{kind: string, reference: string, quantity: int}> $surprises one per box, in the order of the days
     */
    public function __construct(
        public string $id = '',
        public string $title = '',
        public string $timezone = 'UTC',
        public string $firstDate = '',
        public ?string $closingDate = null,
        public PolicyKind $policy = PolicyKind::UntilClosing,
        public int $catchUpDays = 0,
        public bool $published = false,
        public array $surprises = [],
    ) {
    }

    public static function of(CalendarRecord $record): self
    {
        return new self($record->id, $record->title, $record->timezone, $record->firstDate, $record->closingDate, $record->policy, $record->catchUpDays, $record->published, $record->surprises);
    }

    public function toRecord(): CalendarRecord
    {
        return new CalendarRecord($this->id, $this->title, $this->timezone, $this->firstDate, $this->closingDate, $this->policy, $this->catchUpDays, $this->published, $this->surprises);
    }

    /**
     * Writes the fields to the record they were read from, except its identifier.
     *
     * @throws LogicException when the record has another identifier
     */
    public function applyTo(CalendarRecord $record): void
    {
        if ($this->id !== $record->id) {
            throw new LogicException(\sprintf('The calendar "%s" keeps its identifier, which its openings are kept under: the form holds "%s".', $record->id, $this->id));
        }

        $record->title = $this->title;
        $record->timezone = $this->timezone;
        $record->firstDate = $this->firstDate;
        $record->closingDate = $this->closingDate;
        $record->policy = $this->policy;
        $record->catchUpDays = $this->catchUpDays;
        $record->published = $this->published;
        $record->surprises = $this->surprises;
    }
}
