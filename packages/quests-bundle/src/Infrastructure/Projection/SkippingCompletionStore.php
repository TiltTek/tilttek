<?php

declare(strict_types=1);

namespace Tilttek\QuestsBundle\Infrastructure\Projection;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Psr\Log\LoggerInterface;
use Tilttek\Quests\Completion;
use Tilttek\Quests\Store\CompletionStore;
use Tilttek\QuestsBundle\Infrastructure\Exception\IdentifierTaken;

/**
 * The completions as the projection keeps them: one that a subject whose identifier differs by final spaces only
 * already has is logged and skipped, so that one member does not stop the projection for all.
 */
final class SkippingCompletionStore implements CompletionStore
{
    private ?Completion $skipped = null;

    public function __construct(
        private readonly CompletionStore $completions,
        private readonly string $projection,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    #[Override]
    public function add(Completion $completion): bool
    {
        try {
            return $this->completions->add($completion);
        } catch (IdentifierTaken) {
            $this->skipped = $completion;
            $this->logger?->error('The projection "{projection}" skipped the quest "{quest}" accomplished by "{subject}": this identifier differs by final spaces only from one that already accomplished it. Correct one of the two, then rebuild the projection.', [
                'projection' => $this->projection,
                'subject' => $completion->subject->toString(),
                'quest' => $completion->quest,
            ]);

            return false;
        }
    }

    /**
     * Whether this completion is the last one skipped.
     */
    public function skipped(Completion $completion): bool
    {
        return $this->skipped === $completion;
    }

    #[Override]
    public function find(string $quest, string $occurrence, ResourceReference $subject): ?Completion
    {
        return $this->completions->find($quest, $occurrence, $subject);
    }

    #[Override]
    public function latest(string $quest, ResourceReference $subject): ?Completion
    {
        return $this->completions->latest($quest, $subject);
    }

    #[Override]
    public function ofSubject(ResourceReference $subject): array
    {
        return $this->completions->ofSubject($subject);
    }

    #[Override]
    public function forget(?DateTimeImmutable $since): array
    {
        return $this->completions->forget($since);
    }

    #[Override]
    public function eraseSubject(ResourceReference $subject): int
    {
        return $this->completions->eraseSubject($subject);
    }
}
