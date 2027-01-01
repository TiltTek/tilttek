<?php

declare(strict_types=1);

namespace Tilttek\Activity\Projection;

/**
 * A projection told when the replay of a rebuild is over: one that announces what it derives waits until then, and
 * announces only what the rebuild changed.
 */
interface ReplayedProjection extends Projection
{
    /**
     * Called once the activities a rebuild hands again have all been, before those written since it began; never by an
     * ordinary catch-up. The rebuild is finished by then: when this fails, the next catch-up goes on without calling it
     * again.
     */
    public function replayed(): void;
}
