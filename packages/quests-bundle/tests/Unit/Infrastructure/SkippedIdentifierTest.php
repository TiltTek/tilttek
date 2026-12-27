<?php

declare(strict_types=1);

namespace Tilttek\QuestsBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Exception\TableNotFoundException;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Quests\QuestProjection;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\QuestsTables;
use Tilttek\QuestsBundle\Infrastructure\Projection\SkippingCompletionStore;
use Tilttek\QuestsBundle\Infrastructure\Projection\SkippingObserver;
use Tilttek\QuestsBundle\Tests\Unit\Fixture\ProjectionKit;

#[CoversClass(SkippingCompletionStore::class)]
#[CoversClass(SkippingObserver::class)]
final class SkippedIdentifierTest extends SkippedIdentifierTestCase
{
    use IgnoringFinalSpaces;

    public function testAnyOtherErrorStopsTheProjection(): void
    {
        $connection = $this->connection();
        $kit = new ProjectionKit($connection, self::CONFIG, QuestProjection::class);
        $connection->executeStatement('DROP TABLE '.QuestsTables::COMPLETIONS);

        try {
            $kit->record('a1', 'member:ann', 'walk.done');
            self::fail('The projection stops.');
        } catch (TableNotFoundException) {
            self::assertSame([], $kit->logger->lines);
        }
    }
}
