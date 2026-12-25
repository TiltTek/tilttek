<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

use DateTimeImmutable;
use DateTimeInterface;
use Tilttek\LegacyCampaign\Exception\InvalidLegacyCampaign;
use Tilttek\LegacyCampaign\Internal\Guard;
use Tilttek\LegacyCampaign\Internal\Record;

/**
 * A whole campaign read back from the export of its game master, ready for `LegacyCampaign::restore()`. The file is
 * believed about nothing: its journal is replayed line by line under the rules of the game, and must end where its
 * sheet says the campaign stands.
 */
final readonly class CampaignExport
{
    /**
     * @param list<Element>         $elements  in the order they were added
     * @param list<Envelope>        $envelopes in the order they were sealed
     * @param list<PermanentChange> $journal   in the order of its sequence
     */
    private function __construct(
        public string $campaign,
        public array $elements,
        public array $envelopes,
        public array $journal,
    ) {
    }

    /**
     * @param mixed $export what `json_decode($json, true)` gives of an `export()`
     *
     * @throws InvalidLegacyCampaign when the export has another format, is the one of the players, which leaves out what
     *                               they have not seen, is out of shape or of bounds, or tells a story the rules refuse
     */
    public static function read(mixed $export): self
    {
        if (!\is_array($export)) {
            throw InvalidLegacyCampaign::because('An export is an object, decoded into an array.');
        }

        $root = new Record($export);

        if (LegacyCampaign::EXPORT_FORMAT !== $root->string('format')) {
            throw InvalidLegacyCampaign::because(\sprintf('An export is read in the format "%s" only.', LegacyCampaign::EXPORT_FORMAT));
        }

        $sheet = $root->record('sheet');

        if (Perspective::GameMaster->value !== $sheet->string('perspective')) {
            throw InvalidLegacyCampaign::because('Only the export of the game master holds the whole campaign.');
        }

        $campaign = Guard::identifier($sheet->string('campaign'), 'a campaign');
        $elementRecords = $sheet->records('elements', LegacyCampaign::MAX_ELEMENTS);
        $envelopeRecords = $sheet->records('envelopes', LegacyCampaign::MAX_ENVELOPES);
        $elements = self::elements($campaign, $elementRecords);
        $envelopes = self::envelopes($campaign, $envelopeRecords, $elements);
        $journal = array_map(
            static fn (Record $record): PermanentChange => self::change($campaign, $record),
            $root->records('journal', LegacyCampaign::MAX_CHANGES),
        );

        $added = array_values($elements);
        $state = self::replay(CampaignState::replay($added, []), $elements, $envelopes, $journal);
        self::compare($sheet, $elementRecords, $envelopeRecords, $envelopes, $state);

        return new self($campaign, $added, array_values($envelopes), $journal);
    }

    /**
     * @param list<Record> $records
     *
     * @return array<string, Element> by identifier
     */
    private static function elements(string $campaign, array $records): array
    {
        $elements = [];

        foreach ($records as $record) {
            $element = new Element($record->string('id'), $campaign, $record->string('kind'), $record->string('name'), $record->bool('unlockedFromStart'));

            if (isset($elements[$element->id])) {
                throw InvalidLegacyCampaign::because(\sprintf('The export holds the element "%s" twice.', $element->id));
            }

            $elements[$element->id] = $element;
        }

        return $elements;
    }

    /**
     * @param list<Record>           $records
     * @param array<string, Element> $elements
     *
     * @return array<string, Envelope> by identifier
     */
    private static function envelopes(string $campaign, array $records, array $elements): array
    {
        $envelopes = [];

        foreach ($records as $record) {
            $envelope = new Envelope(
                $record->string('id'),
                $campaign,
                $record->string('label'),
                Condition::fromRecord($record->record('condition')),
                $record->string('content'),
                $record->strings('unlocks', Envelope::MAX_UNLOCKS),
            );

            if (isset($envelopes[$envelope->id])) {
                throw InvalidLegacyCampaign::because(\sprintf('The export holds the envelope "%s" twice.', $envelope->id));
            }

            foreach ([...$envelope->condition->elements(), ...$envelope->unlocks] as $id) {
                if (!isset($elements[$id])) {
                    throw InvalidLegacyCampaign::because(\sprintf('The envelope "%s" names the element "%s", which the export does not hold.', $envelope->id, $id));
                }
            }

            $envelopes[$envelope->id] = $envelope;
        }

        return $envelopes;
    }

    private static function change(string $campaign, Record $record): PermanentChange
    {
        $sticker = $record->nullableRecord('sticker');

        return new PermanentChange(
            $campaign,
            $record->int('sequence'),
            ChangeKind::tryFrom($record->string('kind')) ?? throw InvalidLegacyCampaign::because('The kind of a change is not one the library knows.'),
            $record->string('subject'),
            new Occasion($record->date('at'), $record->string('by'), $record->nullableString('session'), $record->string('note'), $record->nullableString('dueSession')),
            $sticker instanceof Record ? new Sticker($sticker->string('slug'), $sticker->string('text')) : null,
            $record->nullableInt('cause'),
            $record->nullableInt('week'),
        );
    }

    /**
     * @param CampaignState           $state     the campaign before its first change
     * @param array<string, Element>  $elements
     * @param array<string, Envelope> $envelopes
     * @param list<PermanentChange>   $journal
     */
    private static function replay(CampaignState $state, array $elements, array $envelopes, array $journal): CampaignState
    {
        $openings = [];
        $previous = null;

        foreach ($journal as $change) {
            $last = $state->changedAt();

            if ($change->sequence !== $state->sequence() + 1 || ($last instanceof DateTimeImmutable && $change->occasion->at < $last)) {
                throw InvalidLegacyCampaign::because('The journal of an export is numbered from 1 without gaps, and dated in order.');
            }

            if (ChangeKind::EnvelopeOpened === $change->kind) {
                $envelope = $envelopes[$change->subject] ?? null;
                $allowed = $envelope instanceof Envelope && !$state->isOpened($envelope->id) && self::mayOpen($envelope, $change, $state);

                if ($envelope instanceof Envelope) {
                    $openings[$change->sequence] = $envelope;
                }
            } elseif (ChangeKind::WeekStarted === $change->kind) {
                $allowed = null === $change->cause && $change->week === $state->week() + 1 && ([] !== $elements || [] !== $envelopes);
            } else {
                $allowed = isset($elements[$change->subject]) && self::mayChange($change, $state, $openings);
            }

            if (!$allowed || !self::follows($change, $previous)) {
                throw InvalidLegacyCampaign::because(\sprintf('The change %d of the export is not one its campaign could have taken.', $change->sequence));
            }

            $state = $state->with($change);
            $previous = $change;
        }

        return $state;
    }

    /**
     * Whether a change with a cause stands where the service writes it: an opening right after the change that met its
     * condition, an unlocking right after its envelope or the one before it from the same envelope, on the same occasion.
     */
    private static function follows(PermanentChange $change, ?PermanentChange $previous): bool
    {
        if (null === $change->cause) {
            return true;
        }

        return $previous instanceof PermanentChange
            && ($change->cause === $previous->sequence || (ChangeKind::Unlocked === $change->kind && ChangeKind::Unlocked === $previous->kind && $change->cause === $previous->cause))
            && '' === $change->occasion->note
            && !$change->occasion->isCatchUp()
            && $change->occasion->by === $previous->occasion->by
            && $change->occasion->session === $previous->occasion->session
            && $change->occasion->at->format('U.u') === $previous->occasion->at->format('U.u');
    }

    /** By hand, a manual envelope or one whose condition is met; after another change, only one whose condition is met. */
    private static function mayOpen(Envelope $envelope, PermanentChange $change, CampaignState $state): bool
    {
        return $envelope->condition->isManual() ? null === $change->cause : $envelope->condition->isMetBy($state);
    }

    /**
     * @param array<int, Envelope> $openings the envelopes opened so far, by the sequence of their opening
     */
    private static function mayChange(PermanentChange $change, CampaignState $state, array $openings): bool
    {
        $status = $state->status($change->subject);

        if (ChangeKind::Unlocked === $change->kind) {
            return ElementStatus::Locked === $status
                && (null === $change->cause || (isset($openings[$change->cause]) && \in_array($change->subject, $openings[$change->cause]->unlocks, true)));
        }

        if (null !== $change->cause) {
            return false;
        }

        return ChangeKind::Destroyed === $change->kind
            ? ElementStatus::Destroyed !== $status
            : ElementStatus::Unlocked === $status && \count($state->stickers($change->subject)) < LegacyCampaign::MAX_STICKERS;
    }

    /**
     * Refuses an export whose sheet and journal disagree: a line lost, or a line written by another hand.
     *
     * @param list<Record>            $elements
     * @param list<Record>            $envelopes
     * @param array<string, Envelope> $sealed
     */
    private static function compare(Record $sheet, array $elements, array $envelopes, array $sealed, CampaignState $state): void
    {
        $agree = $sheet->int('changes') === $state->sequence()
            && $sheet->int('week') === $state->week()
            && $sheet->nullableString('changedAt') === $state->changedAt()?->format(DateTimeInterface::RFC3339_EXTENDED);

        foreach ($elements as $record) {
            $id = $record->string('id');
            $stickers = array_map(
                static fn (Record $sticker): array => ['slug' => $sticker->string('slug'), 'text' => $sticker->string('text')],
                $record->records('stickers', LegacyCampaign::MAX_STICKERS),
            );

            $agree = $agree
                && $record->string('status') === $state->status($id)->value
                && $stickers === array_map(static fn (Sticker $sticker): array => $sticker->jsonSerialize(), $state->stickers($id));
        }

        foreach ($envelopes as $record) {
            $id = $record->string('id');
            $opened = $state->isOpened($id);

            // An opening leaves nothing it held in the box.
            $agree = $agree
                && $record->bool('opened') === $opened
                && (!$opened || array_all($sealed[$id]->unlocks, static fn (string $element): bool => ElementStatus::Locked !== $state->status($element)));
        }

        if (!$agree) {
            throw InvalidLegacyCampaign::because('The sheet of the export does not stand where its journal leads.');
        }
    }
}
