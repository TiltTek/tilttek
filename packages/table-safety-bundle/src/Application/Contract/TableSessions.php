<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Application\Contract;

use Phil\Resource\ResourceReference;

/**
 * The sessions of a table: the application answers, from its own calendar, whether a participant may give their stars
 * and wishes for one. A session it does not know keeps nothing, so that a participant cannot fill the store with
 * sessions that never happened.
 */
interface TableSessions
{
    /**
     * Whether the session, by the key in the path, is one of the table's and the participant took part in it.
     */
    public function tookPart(ResourceReference $table, string $session, ResourceReference $participant): bool;
}
