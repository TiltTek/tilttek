<?php

declare(strict_types=1);

namespace Tilttek\Guilds\Contract;

use Tilttek\Guilds\GoalReached;
use Tilttek\Guilds\GuildChanged;

/**
 * Told of each change of a guild and of each goal reached, after the store wrote it: the application relays the
 * event — a notification, a message on its bus — if it wants to. An implementation keeps no state between two calls.
 */
interface GuildObserver
{
    /**
     * Told once.
     */
    public function changed(GuildChanged $event): void;

    /**
     * Told at least once: again when this observer or another failed on the goal. The key of the goal, reached once,
     * tells a repeated event apart.
     */
    public function goalReached(GoalReached $event): void;
}
