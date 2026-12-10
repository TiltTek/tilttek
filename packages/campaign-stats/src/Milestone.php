<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats;

use DateTimeImmutable;

/**
 * A milestone of the campaign: a level reached, a step of the story or a memorable moment, on its date and, when
 * known, at its session.
 */
final readonly class Milestone
{
    public ?string $session;

    public string $label;

    public function __construct(
        public MilestoneKind $kind,
        string $label,
        public DateTimeImmutable $on,
        ?string $session = null,
    ) {
        $this->label = Guard::label($label, 'The label of a milestone');
        $this->session = null === $session ? null : Guard::identifier($session, 'The session of a milestone');
    }
}
