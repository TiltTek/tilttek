<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Contract;

use Tilttek\LegacyCampaign\CampaignExport;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\Exception\LegacyConflict;
use Tilttek\LegacyCampaign\PermanentChange;

/**
 * Keeps the elements, the envelopes and the journal of every campaign. The service checks every rule before it writes;
 * the store keeps what it is given, and appends to a journal only where it left off. Nothing is ever erased.
 *
 * Identifiers are told apart by case. The service counts the elements and the envelopes of a campaign before it adds one:
 * a store several writers share takes the additions to one campaign in turn, since an export past a bound is never read.
 */
interface LegacyCampaignStoreInterface
{
    /** The element, or null when none has the identifier. */
    public function element(string $id): ?Element;

    /**
     * The elements of the campaign, in the order they were first kept.
     *
     * @return list<Element>
     */
    public function elements(string $campaign): array;

    /**
     * Keeps a new element: one already kept is never written over.
     *
     * @throws LegacyConflict when the identifier is already taken, in any campaign
     */
    public function saveElement(Element $element): void;

    /** The envelope, or null when none has the identifier. */
    public function envelope(string $id): ?Envelope;

    /**
     * The envelopes of the campaign, in the order they were first kept.
     *
     * @return list<Envelope>
     */
    public function envelopes(string $campaign): array;

    /**
     * Keeps a new envelope: one already kept is never written over.
     *
     * @throws LegacyConflict when the identifier is already taken, in any campaign
     */
    public function saveEnvelope(Envelope $envelope): void;

    /**
     * The journal of the campaign, in the order of its sequence.
     *
     * @return list<PermanentChange>
     */
    public function journal(string $campaign): array;

    /**
     * Appends the changes, all or none, to the journal of their campaign.
     *
     * @param non-empty-list<PermanentChange> $changes of one campaign, numbered on from its last change
     *
     * @throws LegacyConflict when the first change does not follow the last one kept: another writer appended first
     */
    public function append(array $changes): void;

    /**
     * Keeps a whole campaign, its elements, its envelopes and its journal, all or none.
     *
     * @throws LegacyConflict when the store already holds something of the campaign, or one of the identifiers is taken
     */
    public function restore(CampaignExport $export): void;
}
