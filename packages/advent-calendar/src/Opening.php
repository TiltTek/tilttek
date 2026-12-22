<?php

declare(strict_types=1);

namespace Tilttek\AdventCalendar;

use DateTimeImmutable;
use DateTimeInterface;
use Phil\Resource\ResourceReference;

/**
 * A box a member opened: the calendar, the member, the day, the moment it was first opened and the surprise it held
 * then, which a later change of the calendar does not touch. The surprise is null for an opening kept before 0.3.
 */
final readonly class Opening
{
    public function __construct(
        public string $calendar,
        public ResourceReference $member,
        public int $day,
        public DateTimeImmutable $openedAt,
        public ?Surprise $surprise = null,
    ) {
    }

    /**
     * @return array{calendar: string, member: string, day: int, opened_at: string, surprise: array{kind: string, reference: string, quantity: int}|null}
     */
    public function toArray(): array
    {
        return ['calendar' => $this->calendar, 'member' => $this->member->toString(), 'day' => $this->day, 'opened_at' => $this->openedAt->format(DateTimeInterface::ATOM), 'surprise' => $this->surprise?->toArray()];
    }
}
