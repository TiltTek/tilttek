<?php

declare(strict_types=1);

namespace Tilttek\QuestsBundle\Infrastructure\Projection;

use Override;
use Tilttek\Quests\Duel\Duel;
use Tilttek\Quests\QuestCompleted;
use Tilttek\Quests\QuestObserver;

/**
 * Tells the observer what the projection does, but for the completions its store skipped: the projection announces a
 * completion whether or not the store kept it.
 */
final readonly class SkippingObserver implements QuestObserver
{
    public function __construct(
        private QuestObserver $observer,
        private SkippingCompletionStore $completions,
    ) {
    }

    #[Override]
    public function completed(QuestCompleted $completed): void
    {
        if (!$this->completions->skipped($completed->completion)) {
            $this->observer->completed($completed);
        }
    }

    #[Override]
    public function duelWon(Duel $duel): void
    {
        $this->observer->duelWon($duel);
    }

    #[Override]
    public function duelExpired(Duel $duel): void
    {
        $this->observer->duelExpired($duel);
    }
}
