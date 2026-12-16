<?php

declare(strict_types=1);

namespace Tilttek\Progression\Build;

/**
 * One reason a draft does not hold together: its flaw, the purchase concerned, if any, and a message for the game
 * master.
 */
final readonly class Problem
{
    public function __construct(
        public Flaw $flaw,
        public ?string $purchase,
        public string $message,
    ) {
    }
}
