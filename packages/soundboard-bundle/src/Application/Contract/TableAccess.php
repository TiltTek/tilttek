<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Application\Contract;

use Phil\Resource\ResourceReference;

/**
 * Who the current viewer is at a table: the application answers, from its own members and tables. The answer is the
 * identifier the table's soundboard knows the viewer by — its game master's, or one of its players' —, or null for a
 * viewer who may not listen to the table at all.
 */
interface TableAccess
{
    public function listener(ResourceReference $table): ?string;
}
