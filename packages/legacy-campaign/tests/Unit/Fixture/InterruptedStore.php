<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Tests\Unit\Fixture;

use Closure;
use Override;
use Tilttek\LegacyCampaign\CampaignExport;
use Tilttek\LegacyCampaign\Contract\LegacyCampaignStoreInterface;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\Envelope;

/**
 * A store where another writer passes once, right after the reading named.
 */
final class InterruptedStore implements LegacyCampaignStoreInterface
{
    /** @var array<string, Closure(): mixed> by the method they follow */
    private array $interruptions = [];

    public function __construct(private readonly LegacyCampaignStoreInterface $store)
    {
    }

    /**
     * @param 'journal'|'envelopes'|'elements' $reading
     * @param Closure(): mixed                 $write
     */
    public function after(string $reading, Closure $write): void
    {
        $this->interruptions[$reading] = $write;
    }

    #[Override]
    public function element(string $id): ?Element
    {
        return $this->store->element($id);
    }

    #[Override]
    public function elements(string $campaign): array
    {
        $elements = $this->store->elements($campaign);
        $this->interrupt('elements');

        return $elements;
    }

    #[Override]
    public function saveElement(Element $element): void
    {
        $this->store->saveElement($element);
    }

    #[Override]
    public function envelope(string $id): ?Envelope
    {
        return $this->store->envelope($id);
    }

    #[Override]
    public function envelopes(string $campaign): array
    {
        $envelopes = $this->store->envelopes($campaign);
        $this->interrupt('envelopes');

        return $envelopes;
    }

    #[Override]
    public function saveEnvelope(Envelope $envelope): void
    {
        $this->store->saveEnvelope($envelope);
    }

    #[Override]
    public function journal(string $campaign): array
    {
        $journal = $this->store->journal($campaign);
        $this->interrupt('journal');

        return $journal;
    }

    #[Override]
    public function append(array $changes): void
    {
        $this->store->append($changes);
    }

    #[Override]
    public function restore(CampaignExport $export): void
    {
        $this->store->restore($export);
    }

    private function interrupt(string $reading): void
    {
        $write = $this->interruptions[$reading] ?? null;
        unset($this->interruptions[$reading]);

        if ($write instanceof Closure) {
            $write();
        }
    }
}
