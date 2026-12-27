<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Infrastructure\Projection;

use Override;
use Phil\Resource\ResourceReference;
use Psr\Log\LoggerInterface;
use Tilttek\Collections\SetCompletion;
use Tilttek\Collections\Store\CompletionStore;
use Tilttek\CollectionsBundle\Infrastructure\Exception\IdentifierTaken;

/**
 * The sets completed as the projections keep them: one that a member whose identifier differs by final spaces only
 * already completed is logged and skipped, so that one member does not stop the projections for all.
 */
final readonly class SkippingCompletionStore implements CompletionStore
{
    public function __construct(
        private CompletionStore $completions,
        private ?LoggerInterface $logger = null,
    ) {
    }

    #[Override]
    public function add(SetCompletion $completion): bool
    {
        try {
            return $this->completions->add($completion);
        } catch (IdentifierTaken) {
            $this->logger?->error('A projection skipped the set "{set}" completed by "{member}": this identifier differs by final spaces only from one that already completed it. Correct one of the two, then rebuild the projection.', [
                'member' => $completion->member->toString(),
                'set' => $completion->set,
            ]);

            return false;
        }
    }

    #[Override]
    public function ofMember(ResourceReference $member): array
    {
        return $this->completions->ofMember($member);
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return $this->completions->eraseMember($member);
    }
}
