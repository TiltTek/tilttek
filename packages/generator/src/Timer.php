<?php

declare(strict_types=1);

namespace Tilttek\Generator;

/**
 * A clock in milliseconds that never goes back, for the time limits of a result and of a draw: only the difference between
 * two readings counts.
 */
interface Timer
{
    public function now(): float;
}
