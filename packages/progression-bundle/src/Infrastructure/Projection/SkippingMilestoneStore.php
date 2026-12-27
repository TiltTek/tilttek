<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Infrastructure\Projection;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Progression\ReachedMilestone;
use Tilttek\Progression\Store\MilestoneStore;
use Tilttek\ProgressionBundle\Infrastructure\Exception\IdentifierTaken;

/**
 * The milestones as the projection keeps them: one that a subject whose identifier differs by final spaces only
 * already reached is logged and skipped, so that one member does not stop the projection for all.
 */
final readonly class SkippingMilestoneStore implements MilestoneStore
{
    public function __construct(
        private MilestoneStore $milestones,
        private SkippedIdentifiers $skipped,
    ) {
    }

    #[Override]
    public function reach(ReachedMilestone $reached): bool
    {
        try {
            return $this->milestones->reach($reached);
        } catch (IdentifierTaken) {
            $this->skipped->log($reached->subject, \sprintf('the milestone "%s" of the track "%s"', $reached->milestone, $reached->track));

            return false;
        }
    }

    #[Override]
    public function undelivered(ResourceReference $subject): array
    {
        return $this->milestones->undelivered($subject);
    }

    #[Override]
    public function markDelivered(ReachedMilestone $reached): void
    {
        $this->milestones->markDelivered($reached);
    }

    #[Override]
    public function of(ResourceReference $subject): array
    {
        return $this->milestones->of($subject);
    }

    #[Override]
    public function ofMember(ResourceReference $member): array
    {
        return $this->milestones->ofMember($member);
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return $this->milestones->eraseMember($member);
    }
}
