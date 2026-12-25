<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

use DateTimeImmutable;
use DateTimeInterface;
use JsonSerializable;
use Override;

/**
 * The campaign read at a glance, as one perspective may see it: what is unlocked, what is destroyed, what each element
 * carries, which envelopes are open and which still wait.
 */
final readonly class Sheet implements JsonSerializable
{
    /**
     * @param list<SheetElement> $elements  in the order they were added
     * @param list<EnvelopeView> $envelopes in the order they were added
     * @param int                $changes   the changes of the journal the perspective may read
     * @param int                $week      the week the calendar has reached, 0 before the first one starts
     */
    public function __construct(
        public string $campaign,
        public Perspective $perspective,
        public array $elements,
        public array $envelopes,
        public int $changes,
        public ?DateTimeImmutable $changedAt,
        public int $week,
    ) {
    }

    /**
     * @return list<SheetElement>
     */
    public function withStatus(ElementStatus $status): array
    {
        return array_values(array_filter($this->elements, static fn (SheetElement $line): bool => $line->status === $status));
    }

    /**
     * @return list<EnvelopeView>
     */
    public function opened(): array
    {
        return array_values(array_filter($this->envelopes, static fn (EnvelopeView $envelope): bool => $envelope->opened));
    }

    /**
     * @return list<EnvelopeView>
     */
    public function sealed(): array
    {
        return array_values(array_filter($this->envelopes, static fn (EnvelopeView $envelope): bool => !$envelope->opened));
    }

    /**
     * @return array{campaign: string, perspective: string, elements: list<SheetElement>, envelopes: list<EnvelopeView>, changes: int, changedAt: string|null, week: int}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [
            'campaign' => $this->campaign,
            'perspective' => $this->perspective->value,
            'elements' => $this->elements,
            'envelopes' => $this->envelopes,
            'changes' => $this->changes,
            'changedAt' => $this->changedAt?->format(DateTimeInterface::RFC3339_EXTENDED),
            'week' => $this->week,
        ];
    }
}
