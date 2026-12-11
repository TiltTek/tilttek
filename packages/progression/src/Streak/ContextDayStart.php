<?php

declare(strict_types=1);

namespace Tilttek\Progression\Streak;

use Override;
use Tilttek\Activity\Activity;
use Tilttek\Progression\Contract\DayStartResolver;

/**
 * The time the member's day starts at as the application writes it in the activity's context — `day_start: '04:00'`
 * —, the fallback's when the context has none or one that is no time. Kept with the activity, it stays the same in a
 * rebuild even after the member changes it.
 *
 * The application writes it from the member's profile on the server, never from a value the client sends: a client
 * that chooses the start of each gesture's day can keep a daily streak alive while acting every second day.
 */
final readonly class ContextDayStart implements DayStartResolver
{
    public function __construct(
        private string $key,
        private DayStartResolver $fallback = new FixedDayStart(),
    ) {
    }

    #[Override]
    public function dayStartFor(Activity $activity): int
    {
        $time = $activity->context->get($this->key);

        return (\is_string($time) ? StreakUnit::minutes($time) : null) ?? $this->fallback->dayStartFor($activity);
    }
}
