<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

use DateTimeImmutable;
use Tilttek\LegacyCampaign\Contract\LegacyCampaignStoreInterface;
use Tilttek\LegacyCampaign\Exception\ElementNotFound;
use Tilttek\LegacyCampaign\Exception\EnvelopeNotFound;
use Tilttek\LegacyCampaign\Exception\InvalidLegacyCampaign;
use Tilttek\LegacyCampaign\Exception\LegacyConflict;
use Tilttek\LegacyCampaign\Internal\Guard;

/**
 * A legacy campaign: elements the table unlocks, destroys and marks for good, sealed envelopes that open when their
 * condition is met, a calendar of weeks, and the journal of every permanent change, which nothing undoes.
 */
final readonly class LegacyCampaign
{
    public const int MAX_ELEMENTS = 1_000;

    public const int MAX_ENVELOPES = 200;

    public const int MAX_CHANGES = 10_000;

    public const int MAX_STICKERS = 32;

    public const int MAX_WEEKS = 1_000;

    /** The format of an export, raised when its shape changes, so that a reader knows what it holds. */
    public const string EXPORT_FORMAT = 'tilttek.legacy-campaign/1';

    public function __construct(private LegacyCampaignStoreInterface $store)
    {
    }

    /**
     * Adds an element, in its box or in play from the start; elements may be added once play has begun, as an expansion.
     *
     * @throws LegacyConflict        when an element already has the identifier
     * @throws InvalidLegacyCampaign when the campaign already has its 1,000 elements
     */
    public function addElement(Element $element): Element
    {
        if ($this->store->element($element->id) instanceof Element) {
            throw LegacyConflict::because(\sprintf('An element "%s" already exists.', $element->id));
        }

        if (\count($this->store->elements($element->campaign)) >= self::MAX_ELEMENTS) {
            throw InvalidLegacyCampaign::because(\sprintf('A campaign holds %d elements at most.', self::MAX_ELEMENTS));
        }

        $this->store->saveElement($element);

        return $element;
    }

    /**
     * @throws ElementNotFound when no element has the identifier
     */
    public function element(string $id): Element
    {
        return $this->store->element($id) ?? throw ElementNotFound::withId($id);
    }

    /**
     * Seals an envelope. It opens at the first change after which its condition is met; one whose condition is met
     * already waits for that change, or for `open()`.
     *
     * @throws LegacyConflict        when an envelope already has the identifier, or it names an element of another campaign
     * @throws ElementNotFound       when it names an element that does not exist
     * @throws InvalidLegacyCampaign when the campaign already has its 200 envelopes
     */
    public function addEnvelope(Envelope $envelope): Envelope
    {
        if ($this->store->envelope($envelope->id) instanceof Envelope) {
            throw LegacyConflict::because(\sprintf('An envelope "%s" already exists.', $envelope->id));
        }

        if (\count($this->store->envelopes($envelope->campaign)) >= self::MAX_ENVELOPES) {
            throw InvalidLegacyCampaign::because(\sprintf('A campaign holds %d envelopes at most.', self::MAX_ENVELOPES));
        }

        foreach ([...$envelope->condition->elements(), ...$envelope->unlocks] as $id) {
            if ($this->element($id)->campaign !== $envelope->campaign) {
                throw LegacyConflict::because(\sprintf('The envelope "%s" names the element "%s" of another campaign.', $envelope->id, $id));
            }
        }

        $this->store->saveEnvelope($envelope);

        return $envelope;
    }

    /**
     * @throws EnvelopeNotFound when no envelope has the identifier
     */
    public function envelope(string $id): Envelope
    {
        return $this->store->envelope($id) ?? throw EnvelopeNotFound::withId($id);
    }

    /**
     * Brings a locked element into play.
     *
     * @return non-empty-list<PermanentChange> the change, then the envelopes it opened and what they unlocked
     *
     * @throws ElementNotFound       when no element has the identifier
     * @throws LegacyConflict        when the element is not locked
     * @throws InvalidLegacyCampaign when the occasion is dated before the last change, or the journal is full
     */
    public function unlock(string $element, Occasion $occasion): array
    {
        $campaign = $this->element($element)->campaign;
        [, $envelopes, , $state] = $this->read($campaign);
        $status = $state->status($element);

        if (ElementStatus::Locked !== $status) {
            throw LegacyConflict::because(\sprintf('The element "%s" is already %s.', $element, $status->value));
        }

        return $this->write($campaign, $state, $envelopes, ChangeKind::Unlocked, $element, $occasion);
    }

    /**
     * Destroys an element for good, in play or still in its box: it never comes back.
     *
     * @return non-empty-list<PermanentChange> the change, then the envelopes it opened and what they unlocked
     *
     * @throws ElementNotFound       when no element has the identifier
     * @throws LegacyConflict        when the element is already destroyed
     * @throws InvalidLegacyCampaign when the occasion is dated before the last change, or the journal is full
     */
    public function destroy(string $element, Occasion $occasion): array
    {
        $campaign = $this->element($element)->campaign;
        [, $envelopes, , $state] = $this->read($campaign);

        if (ElementStatus::Destroyed === $state->status($element)) {
            throw LegacyConflict::because(\sprintf('The element "%s" is already destroyed.', $element));
        }

        return $this->write($campaign, $state, $envelopes, ChangeKind::Destroyed, $element, $occasion);
    }

    /**
     * Puts a sticker on an element in play.
     *
     * @return non-empty-list<PermanentChange> the change, then the envelopes it opened and what they unlocked
     *
     * @throws ElementNotFound       when no element has the identifier
     * @throws LegacyConflict        when the element is still locked or destroyed
     * @throws InvalidLegacyCampaign when the element carries its 32 stickers, the occasion is dated before the last
     *                               change, or the journal is full
     */
    public function mark(string $element, Sticker $sticker, Occasion $occasion): array
    {
        $campaign = $this->element($element)->campaign;
        [, $envelopes, , $state] = $this->read($campaign);
        $status = $state->status($element);

        if (ElementStatus::Unlocked !== $status) {
            throw LegacyConflict::because(\sprintf('The element "%s" is %s: only an element in play takes a sticker.', $element, $status->value));
        }

        if (\count($state->stickers($element)) >= self::MAX_STICKERS) {
            throw InvalidLegacyCampaign::because(\sprintf('An element carries %d stickers at most.', self::MAX_STICKERS));
        }

        return $this->write($campaign, $state, $envelopes, ChangeKind::Marked, $element, $occasion, $sticker);
    }

    /**
     * Opens an envelope by hand: a manual one, or one whose condition was met before it was sealed. Never one whose
     * condition is not met: the box keeps its secrets until the story earns them.
     *
     * @return non-empty-list<PermanentChange> the opening, what it unlocked, then the envelopes that opened after it
     *
     * @throws EnvelopeNotFound      when no envelope has the identifier
     * @throws LegacyConflict        when the envelope is already open, or its condition is not met
     * @throws InvalidLegacyCampaign when the occasion is dated before the last change, or the journal is full
     */
    public function open(string $envelope, Occasion $occasion): array
    {
        $found = $this->envelope($envelope);
        [, $envelopes, , $state] = $this->read($found->campaign);

        if ($state->isOpened($envelope)) {
            throw LegacyConflict::because(\sprintf('The envelope "%s" is already open.', $envelope));
        }

        if (!$found->condition->isManual() && !$found->condition->isMetBy($state)) {
            throw LegacyConflict::because(\sprintf('The condition of the envelope "%s" is not met.', $envelope));
        }

        return $this->write($found->campaign, $state, $envelopes, ChangeKind::EnvelopeOpened, $envelope, $occasion);
    }

    /**
     * Starts the next week of the campaign's calendar, one at a time, so that no envelope is passed over: the first call
     * starts week 1. An envelope due by that week opens with it.
     *
     * @return non-empty-list<PermanentChange> the week, then the envelopes it opened and what they unlocked
     *
     * @throws LegacyConflict        when the campaign holds no element and no envelope yet
     * @throws InvalidLegacyCampaign when the identifier is out of its shape, the calendar is at its week 1,000, the
     *                               occasion is dated before the last change, or the journal is full
     */
    public function startNextWeek(string $campaign, Occasion $occasion): array
    {
        [, $envelopes, $elements, $state] = $this->read(Guard::identifier($campaign, 'a campaign'));

        // A mistyped identifier would begin a journal that nothing erases.
        if ([] === $envelopes && [] === $elements) {
            throw LegacyConflict::because(\sprintf('The campaign "%s" holds no element and no envelope yet.', $campaign));
        }

        return $this->write($campaign, $state, $envelopes, ChangeKind::WeekStarted, $campaign, $occasion, week: $state->week() + 1);
    }

    /**
     * What the campaign has become, replayed from its journal.
     */
    public function state(string $campaign): CampaignState
    {
        return $this->read($campaign)[3];
    }

    /**
     * The journal of the campaign. The players read the envelopes opened, the weeks started and the changes to the
     * elements they have seen in play; an element destroyed in its box leaves no line for them.
     *
     * @return list<PermanentChange>
     */
    public function journal(string $campaign, Perspective $perspective): array
    {
        [$journal, , , $state] = $this->read($campaign);

        return $this->visible($state, $journal, $perspective);
    }

    /**
     * The campaign at a glance, as the perspective may see it.
     */
    public function sheet(string $campaign, Perspective $perspective): Sheet
    {
        return $this->view($campaign, $perspective)[0];
    }

    /**
     * The campaign as the perspective may see it, its sheet and its journal, ready for `json_encode()`. The export of the
     * game master is a whole copy, which `CampaignExport::read()` and `restore()` bring back.
     *
     * @return array{format: string, sheet: Sheet, journal: list<PermanentChange>}
     */
    public function export(string $campaign, Perspective $perspective): array
    {
        [$sheet, $journal] = $this->view($campaign, $perspective);

        return ['format' => self::EXPORT_FORMAT, 'sheet' => $sheet, 'journal' => $journal];
    }

    /**
     * Brings back a campaign from the export of its game master, where nothing of it is left: after a loss, or on
     * another site. It never merges into a campaign that has begun.
     *
     * @return CampaignState what the campaign had become
     *
     * @throws LegacyConflict when the campaign already holds something, or another one uses one of its identifiers
     */
    public function restore(CampaignExport $export): CampaignState
    {
        $this->store->restore($export);

        return CampaignState::replay($export->elements, $export->journal);
    }

    /**
     * Reads a campaign while others write to it: the journal first, since every envelope and element it names was kept
     * before it, then the envelopes, then the elements they name.
     *
     * @return array{list<PermanentChange>, list<Envelope>, list<Element>, CampaignState}
     */
    private function read(string $campaign): array
    {
        $journal = $this->store->journal($campaign);
        $envelopes = $this->store->envelopes($campaign);
        $elements = $this->store->elements($campaign);

        return [$journal, $envelopes, $elements, CampaignState::replay($elements, $journal)];
    }

    /**
     * @return array{Sheet, list<PermanentChange>} the sheet, and the lines of the journal it counts
     */
    private function view(string $campaign, Perspective $perspective): array
    {
        [$journal, $sealed, $known, $state] = $this->read($campaign);
        $master = Perspective::GameMaster === $perspective;
        $elements = [];
        $envelopes = [];

        foreach ($known as $element) {
            if ($master || $state->isRevealed($element->id)) {
                $elements[] = new SheetElement($element, $state->status($element->id), $state->stickers($element->id));
            }
        }

        foreach ($sealed as $envelope) {
            $opened = $state->isOpened($envelope->id);
            $readable = $master || $opened;

            $envelopes[] = new EnvelopeView(
                $envelope->id,
                $envelope->label,
                $opened,
                $readable ? $envelope->content : null,
                $readable ? array_values(array_filter($envelope->unlocks, static fn (string $id): bool => $master || $state->isRevealed($id))) : [],
                $master ? $envelope->condition : null,
            );
        }

        $journal = $this->visible($state, $journal, $perspective);
        $last = array_last($journal);

        return [new Sheet($campaign, $perspective, $elements, $envelopes, \count($journal), $last?->occasion->at, $state->week()), $journal];
    }

    /**
     * Records the change, then opens every envelope whose condition it met, and every one those openings met in turn,
     * and appends them all at once: a journal never holds a change without what followed from it.
     *
     * @param list<Envelope> $envelopes read with the state, so that it holds every element they name
     *
     * @return non-empty-list<PermanentChange>
     */
    private function write(string $campaign, CampaignState $state, array $envelopes, ChangeKind $kind, string $subject, Occasion $occasion, ?Sticker $sticker = null, ?int $week = null): array
    {
        $last = $state->changedAt();

        if ($last instanceof DateTimeImmutable && $occasion->at < $last) {
            throw InvalidLegacyCampaign::because('A change is dated at or after the last one of its journal.');
        }

        $first = new PermanentChange($campaign, $state->sequence() + 1, $kind, $subject, $occasion, $sticker, week: $week);
        $changes = [$first];
        $state = $state->with($first);
        $following = $occasion->forConsequences();

        if (ChangeKind::EnvelopeOpened === $kind) {
            $state = $this->unlockContent($this->envelope($subject), $state, $first->sequence, $following, $changes);
        }

        do {
            $due = array_find($envelopes, static fn (Envelope $envelope): bool => !$state->isOpened($envelope->id) && $envelope->condition->isMetBy($state));

            if ($due instanceof Envelope) {
                $opening = new PermanentChange($campaign, $state->sequence() + 1, ChangeKind::EnvelopeOpened, $due->id, $following, cause: $state->sequence());
                $changes[] = $opening;
                $state = $this->unlockContent($due, $state->with($opening), $opening->sequence, $following, $changes);
            }
        } while ($due instanceof Envelope);

        if ($state->sequence() > self::MAX_CHANGES) {
            throw InvalidLegacyCampaign::because(\sprintf('The journal of a campaign holds %d changes at most.', self::MAX_CHANGES));
        }

        $this->store->append($changes);

        return $changes;
    }

    /**
     * Unlocks what an opened envelope holds, leaving alone what is already in play or destroyed.
     *
     * @param non-empty-list<PermanentChange> $changes
     *
     * @param-out non-empty-list<PermanentChange> $changes
     */
    private function unlockContent(Envelope $envelope, CampaignState $state, int $opening, Occasion $occasion, array &$changes): CampaignState
    {
        foreach ($envelope->unlocks as $id) {
            if (ElementStatus::Locked === $state->status($id)) {
                $unlock = new PermanentChange($envelope->campaign, $state->sequence() + 1, ChangeKind::Unlocked, $id, $occasion, cause: $opening);
                $changes[] = $unlock;
                $state = $state->with($unlock);
            }
        }

        return $state;
    }

    /**
     * @param list<PermanentChange> $journal
     *
     * @return list<PermanentChange>
     */
    private function visible(CampaignState $state, array $journal, Perspective $perspective): array
    {
        if (Perspective::GameMaster === $perspective) {
            return $journal;
        }

        return array_values(array_filter($journal, static fn (PermanentChange $change): bool => \in_array($change->kind, [ChangeKind::EnvelopeOpened, ChangeKind::WeekStarted], true) || $state->isRevealed($change->subject)));
    }
}
