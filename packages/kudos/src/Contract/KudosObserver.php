<?php

declare(strict_types=1);

namespace Tilttek\Kudos\Contract;

use Tilttek\Kudos\KudosCancelled;
use Tilttek\Kudos\KudosGiven;

/**
 * Told of thanks given or cancelled, after the journal wrote them: the application relays the event — a notification, a
 * message on its bus — if it wants to.
 */
interface KudosObserver
{
    /**
     * Told at least once: again when this observer or another failed on the thanks. The key of the event tells a
     * repeated one apart. A request repeated under the same key tells nothing once every observer took the event.
     */
    public function given(KudosGiven $event): void;

    /**
     * Told once.
     */
    public function cancelled(KudosCancelled $event): void;
}
