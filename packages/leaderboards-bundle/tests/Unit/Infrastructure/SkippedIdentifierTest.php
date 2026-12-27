<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Exception\TableNotFoundException;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Leaderboards\LeaderboardProjection;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\LeaderboardsTables;
use Tilttek\LeaderboardsBundle\Infrastructure\Projection\SkippedMembers;
use Tilttek\LeaderboardsBundle\Infrastructure\Projection\SkippingLeagueStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Projection\SkippingScoreStore;
use Tilttek\LeaderboardsBundle\Tests\Unit\Fixture\ProjectionKit;

#[CoversClass(SkippedMembers::class)]
#[CoversClass(SkippingLeagueStore::class)]
#[CoversClass(SkippingScoreStore::class)]
final class SkippedIdentifierTest extends SkippedIdentifierTestCase
{
    use IgnoringFinalSpaces;

    public function testAnyOtherErrorStopsTheProjection(): void
    {
        foreach ([LeaderboardsTables::SCORES, LeaderboardsTables::LEAGUE_MEMBERSHIPS] as $table) {
            $connection = $this->connection();
            $kit = new ProjectionKit($connection, self::CONFIG, LeaderboardProjection::class);
            $connection->executeStatement('DROP TABLE '.$table);

            try {
                $kit->record('a1', 'member:ann', 'game.played');
                self::fail('The projection stops.');
            } catch (TableNotFoundException) {
                self::assertSame([], $kit->logger->lines);
            }
        }
    }
}
