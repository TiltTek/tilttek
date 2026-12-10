<?php

declare(strict_types=1);

namespace Tilttek\Sets\Tests\Unit\Fixture;

use DateTimeImmutable;
use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\Sets\Completion;
use Tilttek\Sets\Contract\DeliveryClaims;

/**
 * A dispatcher whose handler, while it takes an event, lets a rival process try to claim a completion at each moment
 * given; it keeps whether each claim landed.
 */
final class RivalClaimDispatcher implements EventDispatcherInterface
{
    /** @var list<bool> */
    public array $claimed = [];

    /**
     * @param list<DateTimeImmutable> $moments
     */
    public function __construct(
        private readonly DeliveryClaims $claims,
        private readonly Completion $completion,
        private readonly array $moments,
    ) {
    }

    #[Override]
    public function dispatch(object $event): object
    {
        foreach ($this->moments as $moment) {
            $this->claimed[] = $this->claims->claimDelivery($this->completion, $moment, $moment->modify('+1 day'));
        }

        return $event;
    }
}
