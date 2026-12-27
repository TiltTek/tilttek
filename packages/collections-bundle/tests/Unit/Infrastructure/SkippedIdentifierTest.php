<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Exception\TableNotFoundException;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Collections\Daily\DailyProjection;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\CollectionsTables;
use Tilttek\CollectionsBundle\Infrastructure\Projection\SkippingCompletionStore;
use Tilttek\CollectionsBundle\Tests\Unit\Fixture\ProjectionKit;

#[CoversClass(SkippingCompletionStore::class)]
final class SkippedIdentifierTest extends SkippedIdentifierTestCase
{
    use IgnoringFinalSpaces;

    public function testAnyOtherErrorStopsTheProjection(): void
    {
        $connection = $this->connection();
        $kit = new ProjectionKit($connection, self::CONFIG, DailyProjection::class);
        $connection->executeStatement('DROP TABLE '.CollectionsTables::COMPLETIONS);

        try {
            $kit->record('a1', 'member:ann', 'page.viewed');
            self::fail('The projection stops.');
        } catch (TableNotFoundException) {
            self::assertSame([], $kit->logger->lines);
        }
    }
}
