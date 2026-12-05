<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Event;

/**
 * The items of a pledge were received and its points granted. It is dispatched at least once: a `receive()` replayed
 * after an interruption dispatches it again, while the points stay granted once. It names identifiers only.
 */
final readonly class DonationReceived
{
    public function __construct(
        public string $need,
        public string $pledge,
        public string $donor,
    ) {
    }
}
