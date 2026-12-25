<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

use DateTimeImmutable;
use Tilttek\LegacyCampaign\Exception\ElementNotFound;

/**
 * What a campaign has become: its elements as the journal left them, the stickers they carry, the envelopes opened and
 * the week its calendar has reached. It is read from the journal, never written apart from it, so that the journal stays
 * the one record of the campaign.
 */
final class CampaignState
{
    /** @var array<string, ElementStatus> by element */
    private array $statuses = [];

    /** @var array<string, bool> by element: whether the table has seen it in play, destroyed since or not */
    private array $revealed = [];

    /** @var array<string, list<Sticker>> by element, in the order they were put on */
    private array $stickers = [];

    /** @var array<string, int> the sequence of the change that opened each envelope */
    private array $opened = [];

    private int $week = 0;

    private int $sequence = 0;

    private ?DateTimeImmutable $changedAt = null;

    /**
     * @param list<Element> $elements
     */
    private function __construct(array $elements)
    {
        foreach ($elements as $element) {
            $this->statuses[$element->id] = $element->unlockedFromStart ? ElementStatus::Unlocked : ElementStatus::Locked;
            $this->stickers[$element->id] = [];
            $this->revealed[$element->id] = $element->unlockedFromStart;
        }
    }

    /**
     * Replays the journal over the elements as they stood before it.
     *
     * @param list<Element>         $elements
     * @param list<PermanentChange> $journal  in the order of its sequence
     *
     * @throws ElementNotFound when a change names an element not given
     */
    public static function replay(array $elements, array $journal): self
    {
        $state = new self($elements);

        foreach ($journal as $change) {
            $state->apply($change);
        }

        return $state;
    }

    /**
     * The state after one more change; this one is left as it was.
     *
     * @throws ElementNotFound when the change names an element the state does not hold
     */
    public function with(PermanentChange $change): self
    {
        $next = clone $this;
        $next->apply($change);

        return $next;
    }

    /**
     * @throws ElementNotFound when the state holds no such element
     */
    public function status(string $element): ElementStatus
    {
        return $this->statuses[$element] ?? throw ElementNotFound::withId($element);
    }

    /**
     * Whether the table has seen the element in play: unlocked now, or unlocked before it was destroyed. An element
     * destroyed in its box was never revealed.
     *
     * @throws ElementNotFound when the state holds no such element
     */
    public function isRevealed(string $element): bool
    {
        $this->status($element);

        return $this->revealed[$element];
    }

    /**
     * @return list<Sticker>
     *
     * @throws ElementNotFound when the state holds no such element
     */
    public function stickers(string $element): array
    {
        $this->status($element);

        return $this->stickers[$element];
    }

    /**
     * @throws ElementNotFound when the state holds no such element
     */
    public function hasSticker(string $element, string $slug): bool
    {
        return array_any($this->stickers($element), static fn (Sticker $sticker): bool => $sticker->slug === $slug);
    }

    public function isOpened(string $envelope): bool
    {
        return isset($this->opened[$envelope]);
    }

    /** The week the calendar of the campaign has reached: 0 before the first one starts. */
    public function week(): int
    {
        return $this->week;
    }

    /** The sequence of the last change replayed: 0 before the first. */
    public function sequence(): int
    {
        return $this->sequence;
    }

    /** The date of the last change replayed, or null before the first. */
    public function changedAt(): ?DateTimeImmutable
    {
        return $this->changedAt;
    }

    private function apply(PermanentChange $change): void
    {
        $subject = $change->subject;

        if (ChangeKind::EnvelopeOpened === $change->kind) {
            $this->opened[$subject] = $change->sequence;
        } elseif (null !== $change->week) {
            // A change carries a week when it starts one, and only then.
            $this->week = $change->week;
        } elseif ($change->sticker instanceof Sticker) {
            // A change carries a sticker when it marks an element, and only then.
            $this->status($subject);
            $this->stickers[$subject][] = $change->sticker;
        } elseif (ChangeKind::Unlocked === $change->kind) {
            $this->status($subject);
            $this->statuses[$subject] = ElementStatus::Unlocked;
            $this->revealed[$subject] = true;
        } else {
            $this->status($subject);
            $this->statuses[$subject] = ElementStatus::Destroyed;
        }

        $this->sequence = $change->sequence;
        $this->changedAt = $change->occasion->at;
    }
}
