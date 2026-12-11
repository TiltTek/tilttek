<?php

declare(strict_types=1);

namespace Tilttek\Activity\Contract;

use Phil\Resource\ResourceReference;

/**
 * The members who take no part in the game: the staff, the test accounts, the robots. Their gestures are kept in the
 * journal, as facts the application may read, but no observer is told of them and no projection is handed them, so
 * they earn nothing and appear in no ranking.
 *
 * The answer is read when a gesture is recorded and each time a projection reads the journal: a member taken out of
 * play keeps what the projections already derived until they are rebuilt.
 */
interface OutOfPlay
{
    public function excludes(ResourceReference $member): bool;
}
