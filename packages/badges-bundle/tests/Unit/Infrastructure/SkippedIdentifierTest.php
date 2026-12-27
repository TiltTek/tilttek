<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Exception\TableNotFoundException;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Badges\BadgeProjection;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\BadgesTables;
use Tilttek\BadgesBundle\Infrastructure\Projection\SkippingAwardStore;
use Tilttek\BadgesBundle\Tests\Unit\Fixture\ProjectionKit;

#[CoversClass(SkippingAwardStore::class)]
final class SkippedIdentifierTest extends SkippedIdentifierTestCase
{
    use IgnoringFinalSpaces;

    public function testAnyOtherErrorStopsTheProjection(): void
    {
        $connection = $this->connection();
        $kit = new ProjectionKit($connection, self::CONFIG, BadgeProjection::class);
        $connection->executeStatement('DROP TABLE '.BadgesTables::AWARDS);

        try {
            $kit->record('a1', 'member:ann', 'news.commented');
            self::fail('The projection stops.');
        } catch (TableNotFoundException) {
            self::assertSame([], $kit->logger->lines);
        }
    }
}
