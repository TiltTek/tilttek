<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

use DateTimeInterface;
use JsonSerializable;
use Override;
use Tilttek\LegacyCampaign\Exception\InvalidLegacyCampaign;
use Tilttek\LegacyCampaign\Internal\Guard;

/**
 * One line of the journal of a campaign: numbered, dated, and never undone. A mistake is answered by another change,
 * never by an erasure.
 */
final readonly class PermanentChange implements JsonSerializable
{
    /**
     * @param int          $sequence its place in the journal of its campaign, from 1, without gaps
     * @param string       $subject  the element changed, the envelope opened, or the campaign itself when a week starts
     * @param Sticker|null $sticker  the sticker put on, for a change of the kind Marked only
     * @param int|null     $cause    the change this one follows from: the one that met a condition, the envelope opened
     * @param int|null     $week     the week that starts, for a change of the kind WeekStarted only
     *
     * @throws InvalidLegacyCampaign when a value is out of its shape
     */
    public function __construct(
        public string $campaign,
        public int $sequence,
        public ChangeKind $kind,
        public string $subject,
        public Occasion $occasion,
        public ?Sticker $sticker = null,
        public ?int $cause = null,
        public ?int $week = null,
    ) {
        Guard::identifier($campaign, 'a campaign');
        Guard::identifier($subject, match ($kind) {
            ChangeKind::EnvelopeOpened => 'an envelope',
            ChangeKind::WeekStarted => 'a campaign',
            default => 'an element',
        });

        if ($sequence < 1) {
            throw InvalidLegacyCampaign::because(\sprintf('The sequence of a change is 1 or more, not %d.', $sequence));
        }

        if ((ChangeKind::Marked === $kind) !== ($sticker instanceof Sticker)) {
            throw InvalidLegacyCampaign::because('A change carries a sticker when it marks an element, and only then.');
        }

        if ((ChangeKind::WeekStarted === $kind) !== (null !== $week)) {
            throw InvalidLegacyCampaign::because('A change carries a week when it starts one, and only then.');
        }

        if (null !== $week) {
            Guard::week($week);

            if ($subject !== $campaign) {
                throw InvalidLegacyCampaign::because('A week starts for the campaign of its journal.');
            }
        }

        if (null !== $cause && ($cause < 1 || $cause >= $sequence)) {
            throw InvalidLegacyCampaign::because('A change follows from an earlier change of its journal.');
        }
    }

    /**
     * @return array{sequence: int, kind: string, subject: string, sticker: Sticker|null, cause: int|null, week: int|null, at: string, by: string, session: string|null, dueSession: string|null, note: string}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [
            'sequence' => $this->sequence,
            'kind' => $this->kind->value,
            'subject' => $this->subject,
            'sticker' => $this->sticker,
            'cause' => $this->cause,
            'week' => $this->week,
            'at' => $this->occasion->at->format(DateTimeInterface::RFC3339_EXTENDED),
            'by' => $this->occasion->by,
            'session' => $this->occasion->session,
            'dueSession' => $this->occasion->dueSession,
            'note' => $this->occasion->note,
        ];
    }
}
