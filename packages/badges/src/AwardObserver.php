<?php

declare(strict_types=1);

namespace Tilttek\Badges;

/**
 * Told when a member earns a badge or loses one, to notify them or to show it at once.
 *
 * Told at least once: a notice the observer failed on is given again, so the same award can be told twice. An
 * observer is idempotent: it recognises an award by its member and `Award::occurrence()`, and does nothing for a notice
 * it has already acted on. The badge and the number do not suffice: a badge lost and earned again keeps its number.
 */
interface AwardObserver
{
    public function awarded(Award $award, Badge $badge): void;

    public function revoked(Award $award, Badge $badge): void;
}
