<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Unit\Fixture;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\SoundboardBundle\Application\Contract\TableAccess;

/**
 * The current viewer at each table, by the table's reference; null at the others. Changed by a test to sit someone else.
 */
final class Seats implements TableAccess
{
    /**
     * @param array<string, string> $listeners
     */
    public function __construct(public array $listeners = [])
    {
    }

    #[Override]
    public function listener(ResourceReference $table): ?string
    {
        return $this->listeners[$table->toString()] ?? null;
    }
}
