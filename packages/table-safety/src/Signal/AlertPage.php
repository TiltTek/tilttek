<?php

declare(strict_types=1);

namespace Tilttek\TableSafety\Signal;

/**
 * A page of the alerts the game master has not seen yet, oldest first. The next one starts after the last alert of this
 * one rather than at a rank, so that alerts seen meanwhile never make it skip any.
 */
final readonly class AlertPage
{
    /**
     * @param list<Signal> $signals
     * @param ?string      $next    the identifier to ask the next page after; null when this one is the last
     */
    public function __construct(
        public array $signals,
        public ?string $next = null,
    ) {
    }
}
