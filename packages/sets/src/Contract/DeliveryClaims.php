<?php

declare(strict_types=1);

namespace Tilttek\Sets\Contract;

use DateTimeImmutable;
use Tilttek\Sets\Completion;

/**
 * What a completion store adds so that two processes delivering the same completion at once tell it once: each claims
 * the completion before its event is dispatched, and only the one whose claim lands dispatches it. A store implements
 * it beside {@see CompletionStore}; without it, `Sets` tells such a completion twice.
 */
interface DeliveryClaims
{
    /**
     * Claims an undelivered completion until `$until`, and says whether it did: a completion delivered, or claimed by
     * another process until after `$now`, is not claimed. Marking it delivered or releasing it ends the claim.
     */
    public function claimDelivery(Completion $completion, DateTimeImmutable $now, DateTimeImmutable $until): bool;

    /**
     * Ends the claim of a completion whose event was not delivered, for the next attempt.
     */
    public function releaseDelivery(Completion $completion): void;
}
