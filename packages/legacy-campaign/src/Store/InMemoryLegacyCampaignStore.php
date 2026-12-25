<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Store;

use Override;
use Tilttek\LegacyCampaign\CampaignExport;
use Tilttek\LegacyCampaign\Contract\LegacyCampaignStoreInterface;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\Exception\LegacyConflict;
use Tilttek\LegacyCampaign\PermanentChange;

/**
 * The elements, envelopes and journals in memory, for tests: they last as long as the object.
 */
final class InMemoryLegacyCampaignStore implements LegacyCampaignStoreInterface
{
    /** @var array<string, Element> by identifier, in the order first kept */
    private array $elements = [];

    /** @var array<string, Envelope> by identifier, in the order first kept */
    private array $envelopes = [];

    /** @var array<string, list<PermanentChange>> by campaign */
    private array $journals = [];

    #[Override]
    public function element(string $id): ?Element
    {
        return $this->elements[$id] ?? null;
    }

    #[Override]
    public function elements(string $campaign): array
    {
        return array_values(array_filter($this->elements, static fn (Element $element): bool => $element->campaign === $campaign));
    }

    #[Override]
    public function saveElement(Element $element): void
    {
        if (isset($this->elements[$element->id])) {
            throw LegacyConflict::because(\sprintf('An element "%s" already exists.', $element->id));
        }

        $this->elements[$element->id] = $element;
    }

    #[Override]
    public function envelope(string $id): ?Envelope
    {
        return $this->envelopes[$id] ?? null;
    }

    #[Override]
    public function envelopes(string $campaign): array
    {
        return array_values(array_filter($this->envelopes, static fn (Envelope $envelope): bool => $envelope->campaign === $campaign));
    }

    #[Override]
    public function saveEnvelope(Envelope $envelope): void
    {
        if (isset($this->envelopes[$envelope->id])) {
            throw LegacyConflict::because(\sprintf('An envelope "%s" already exists.', $envelope->id));
        }

        $this->envelopes[$envelope->id] = $envelope;
    }

    #[Override]
    public function journal(string $campaign): array
    {
        return $this->journals[$campaign] ?? [];
    }

    #[Override]
    public function append(array $changes): void
    {
        $campaign = $changes[0]->campaign;
        $journal = $this->journal($campaign);

        if ($changes[0]->sequence !== \count($journal) + 1) {
            throw LegacyConflict::because(\sprintf('The journal of "%s" has moved on: reload the campaign and try again.', $campaign));
        }

        $this->journals[$campaign] = [...$journal, ...$changes];
    }

    #[Override]
    public function restore(CampaignExport $export): void
    {
        if ([] !== $this->elements($export->campaign) || [] !== $this->envelopes($export->campaign) || [] !== $this->journal($export->campaign)) {
            throw LegacyConflict::because(\sprintf('The campaign "%s" has already begun: an export is restored where nothing of it is left.', $export->campaign));
        }

        $elements = array_column($export->elements, null, 'id');
        $envelopes = array_column($export->envelopes, null, 'id');

        if ([] !== array_intersect_key($elements, $this->elements) || [] !== array_intersect_key($envelopes, $this->envelopes)) {
            throw LegacyConflict::because(\sprintf('Another campaign already uses an identifier of "%s".', $export->campaign));
        }

        $this->elements += $elements;
        $this->envelopes += $envelopes;
        $this->journals[$export->campaign] = $export->journal;
    }
}
