<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Exception\TableNotFoundException;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Progression\ProgressionProjection;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\DbalStreakStore;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\ProgressionTables;
use Tilttek\ProgressionBundle\Infrastructure\Projection\SkippedIdentifiers;
use Tilttek\ProgressionBundle\Infrastructure\Projection\SkippingMilestoneStore;
use Tilttek\ProgressionBundle\Infrastructure\Projection\SkippingStreakStore;
use Tilttek\ProgressionBundle\Tests\Unit\Fixture\ProjectionKit;

#[CoversClass(DbalStreakStore::class)]
#[CoversClass(SkippedIdentifiers::class)]
#[CoversClass(SkippingMilestoneStore::class)]
#[CoversClass(SkippingStreakStore::class)]
final class SkippedIdentifierTest extends SkippedIdentifierTestCase
{
    use IgnoringFinalSpaces;

    public function testAnyOtherErrorStopsTheProjection(): void
    {
        foreach ([ProgressionTables::MILESTONES, ProgressionTables::STATES] as $table) {
            $connection = $this->connection();
            $kit = new ProjectionKit($connection, self::CONFIG, ProgressionProjection::class);
            $connection->executeStatement('DROP TABLE '.$table);

            try {
                $kit->record('a1', 'member:ann', 'game.finished');
                self::fail('The projection stops.');
            } catch (TableNotFoundException) {
                self::assertSame([], $kit->logger->lines);
            }
        }
    }
}
