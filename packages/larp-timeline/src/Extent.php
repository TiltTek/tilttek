<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

use Tilttek\FantasyCalendar\Calendar;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;

/**
 * The days of the bounds of an entry in the calendar of the world, read once when the entry joins a timeline.
 *
 * @internal
 */
final readonly class Extent
{
    /**
     * The order of the world: by the start, an open start first and an unknown one at its end, then by the end.
     *
     * @var array{int, int}
     */
    public array $order;

    /**
     * Whether a dated start or end is blurred: approximate, uncertain, or covering more than a day.
     */
    public bool $blurredStart;

    public bool $blurredEnd;

    private function __construct(public Entry $entry, public ?Span $start, public ?Span $end)
    {
        $this->blurredStart = true === $entry->start->date?->isBlurred();
        $this->blurredEnd = true === $entry->end->date?->isBlurred();
        $span = $this->span();
        $this->order = [
            BoundKind::Open === $entry->start->kind ? \PHP_INT_MIN : $span->first->number,
            BoundKind::Open === $entry->end->kind ? \PHP_INT_MAX : $span->last->number,
        ];
    }

    /**
     * @throws InvalidLarpTimeline when the calendar does not hold a bound, or the end comes before every day of the start
     */
    public static function of(Entry $entry, Calendar $calendar): self
    {
        try {
            $start = $entry->start->date?->range($calendar);
            $end = $entry->end->date?->range($calendar);
        } catch (InvalidLarpTimeline $invalidLarpTimeline) {
            throw InvalidLarpTimeline::because(\sprintf('Entry "%s": %s', $entry->id, $invalidLarpTimeline->getMessage()), $invalidLarpTimeline);
        }

        if ($start instanceof Span && $end instanceof Span && $end->last->number < $start->first->number) {
            throw InvalidLarpTimeline::because(\sprintf('Entry "%s" ends (%s) before it starts (%s).', $entry->id, $entry->end->toString(), $entry->start->toString()));
        }

        return new self($entry, $start, $end);
    }

    /**
     * The first day the entry may cover, or PHP_INT_MIN when its start is open or unknown.
     */
    public function from(): int
    {
        return $this->start instanceof Span ? $this->start->first->number : \PHP_INT_MIN;
    }

    /**
     * The last day the entry may cover, or PHP_INT_MAX when its end is open or unknown.
     */
    public function to(): int
    {
        return $this->end instanceof Span ? $this->end->last->number : \PHP_INT_MAX;
    }

    /**
     * The days of the dated bounds: from the first day of the start to the last day of the end, a bound open or
     * unknown taking the days of the other.
     */
    public function span(): Span
    {
        /** @var Span $from at least one bound is dated */
        $from = $this->start ?? $this->end;
        /** @var Span $to at least one bound is dated */
        $to = $this->end ?? $this->start;

        return new Span($from->first, $to->last);
    }

    public function statusOn(int $day): Status
    {
        $start = $this->start;

        if ($start instanceof Span && $day < $start->first->number) {
            return Status::NotStarted;
        }

        if ($start instanceof Span && $day <= $start->last->number && $this->blurredStart) {
            return Status::MaybeStarted;
        }

        $end = $this->end;
        $startUnknown = BoundKind::Unknown === $this->entry->start->kind;

        return match (true) {
            $end instanceof Span && $day > $end->last->number => Status::Ended,
            $end instanceof Span && $day >= $end->first->number && $this->blurredEnd => Status::MaybeEnded,
            $startUnknown => Status::StartUnknown,
            BoundKind::Unknown === $this->entry->end->kind => Status::EndUnknown,
            default => Status::Ongoing,
        };
    }
}
