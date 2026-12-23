<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Application;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\SoundboardBundle\Application\Contract\TableAccess;

/**
 * Lets nobody listen to a table, until the application names the service that knows its tables.
 */
final readonly class NoTableAccess implements TableAccess
{
    #[Override]
    public function listener(ResourceReference $table): ?string
    {
        return null;
    }
}
