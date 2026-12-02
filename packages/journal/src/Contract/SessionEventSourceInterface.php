<?php

declare(strict_types=1);

namespace Tilttek\Journal\Contract;

use Tilttek\Journal\SessionEvent;

/**
 * What happened in a session, as the application recorded it: the rolls, the cards drawn, the quests, the loot.
 */
interface SessionEventSourceInterface
{
    /**
     * The events of the session, in any order; a draft assembles 200 at most, one block each.
     *
     * @return list<SessionEvent>
     */
    public function events(string $journal, string $session): array;
}
