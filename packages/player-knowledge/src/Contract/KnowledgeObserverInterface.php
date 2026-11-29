<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Contract;

use Tilttek\PlayerKnowledge\Event\KnowledgeEventInterface;

/**
 * Told of each fact once it is kept, by identifiers only.
 */
interface KnowledgeObserverInterface
{
    public function notify(KnowledgeEventInterface $event): void;
}
