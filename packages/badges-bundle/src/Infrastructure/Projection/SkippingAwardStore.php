<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Infrastructure\Projection;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Psr\Log\LoggerInterface;
use Tilttek\Badges\Award;
use Tilttek\Badges\Store\AwardStore;
use Tilttek\BadgesBundle\Infrastructure\Exception\IdentifierTaken;

/**
 * The awards as the projection keeps them: one that a member whose identifier differs by final spaces only already
 * holds is logged and skipped, so that one member does not stop the projection for all.
 */
final class SkippingAwardStore implements AwardStore
{
    private bool $refused = false;

    public function __construct(
        private readonly AwardStore $awards,
        private readonly string $projection,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    #[Override]
    public function add(Award $award): bool
    {
        // The projection goes on to the next number of a repeatable badge, which would take it from the other member.
        if ($this->refused) {
            return false;
        }

        try {
            return $this->awards->add($award);
        } catch (IdentifierTaken) {
            $this->refused = true;
            $this->logger?->error('The projection "{projection}" skipped the badge "{badge}" of "{member}": this identifier differs by final spaces only from one that already holds it. Correct one of the two, then rebuild the projection.', [
                'projection' => $this->projection,
                'member' => $award->member->toString(),
                'badge' => $award->badge,
            ]);

            return false;
        }
    }

    /**
     * The projection reads the awards held before it adds those due, badge by badge.
     */
    #[Override]
    public function of(ResourceReference $member, ?string $badge = null): array
    {
        $this->refused = false;

        return $this->awards->of($member, $badge);
    }

    #[Override]
    public function markDelivered(Award $award): void
    {
        $this->awards->markDelivered($award);
    }

    #[Override]
    public function undelivered(ResourceReference $member): array
    {
        return $this->awards->undelivered($member);
    }

    #[Override]
    public function withdraw(Award $award): bool
    {
        return $this->awards->withdraw($award);
    }

    #[Override]
    public function withdrawn(ResourceReference $member): array
    {
        return $this->awards->withdrawn($member);
    }

    #[Override]
    public function remove(Award $award): void
    {
        $this->awards->remove($award);
    }

    #[Override]
    public function forgetDerived(?DateTimeImmutable $since): array
    {
        return $this->awards->forgetDerived($since);
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return $this->awards->eraseMember($member);
    }
}
