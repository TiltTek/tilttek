<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Application;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\TableSafetyBundle\Application\Contract\TableSessions;

/**
 * The sessions of an application that has not said which sessions its tables hold: none, so that the stars and wishes
 * are refused until the application registers its own `TableSessions`.
 */
final readonly class NoTableSessions implements TableSessions
{
    #[Override]
    public function tookPart(ResourceReference $table, string $session, ResourceReference $participant): bool
    {
        return false;
    }
}
