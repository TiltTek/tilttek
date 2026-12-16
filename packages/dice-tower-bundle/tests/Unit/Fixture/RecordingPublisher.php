<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Fixture;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\DiceTowerBundle\Application\Contract\TowerPublisher;
use Tilttek\DiceTowerBundle\Application\TowerEntry;

/**
 * A publisher that keeps what it is given.
 */
final class RecordingPublisher implements TowerPublisher
{
    /** @var list<TowerEntry> */
    public array $entries = [];

    /** @var list<array{string, int}> the table and the former generation of each renewal */
    public array $renewals = [];

    #[Override]
    public function publish(TowerEntry $entry): void
    {
        $this->entries[] = $entry;
    }

    #[Override]
    public function renewed(ResourceReference $table, int $former): void
    {
        $this->renewals[] = [$table->toString(), $former];
    }
}
