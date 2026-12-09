<?php

declare(strict_types=1);

namespace Tilttek\Sets;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\Clock;

/**
 * Symfony's global clock in UTC, the time of `Clock::get()`: the same as `new Clock(timezone: new DateTimeZone('UTC'))`
 * of symfony/clock, which `Sets` takes by default.
 *
 * @deprecated since 0.3.2, removed in 0.4: use `new Clock(timezone: new DateTimeZone('UTC'))` of symfony/clock
 */
final readonly class UtcClock implements ClockInterface
{
    #[Override]
    public function now(): DateTimeImmutable
    {
        return Clock::get()->now()->setTimezone(new DateTimeZone('UTC'));
    }
}
