<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Tests\Unit\Infrastructure\Store;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Leaderboards\League\Membership;
use Tilttek\Leaderboards\League\Settlement;
use Tilttek\Leaderboards\Store\LeagueStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\DbalLeagueStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\LeaderboardsTables;
use Tilttek\LeaderboardsBundle\Infrastructure\Projection\SkippedMembers;
use Tilttek\LeaderboardsBundle\Infrastructure\Projection\SkippingLeagueStore;
use Tilttek\LeaderboardsBundle\Tests\Unit\Infrastructure\Database;
use Tilttek\LeaderboardsBundle\Tests\Unit\Infrastructure\IgnoringFinalSpaces;

#[CoversClass(SkippedMembers::class)]
#[CoversClass(SkippingLeagueStore::class)]
final class SkippingLeagueStoreTest extends LeagueStoreTestCase
{
    use IgnoringFinalSpaces;

    protected function store(): LeagueStore
    {
        return new SkippingLeagueStore(new DbalLeagueStore(Database::connection()), new SkippedMembers('leaderboards'));
    }

    public function testAMemberRefusedGetsAMembershipThatIsNotKept(): void
    {
        $connection = $this->connection();
        $leagues = new DbalLeagueStore($connection);
        $store = new SkippingLeagueStore($leagues, new SkippedMembers('leaderboards'));
        $at = new DateTimeImmutable('2026-11-04 12:00 UTC');
        $refused = ResourceReference::of('member', 'ann ');
        $store->join('xp', '2026-w45', ResourceReference::of('member', 'ann'), 'bronze', $at, 1);

        self::assertEquals(new Membership('xp', '2026-w45', $refused, 'bronze', 1, $at, cohort: 3), $store->join('xp', '2026-w45', $refused, 'bronze', $at, 1, 3));
        self::assertNull($leagues->membership('xp', '2026-w45', $refused));
    }

    public function testAWeekRefusedIsNotSettled(): void
    {
        $connection = $this->connection();
        $store = new SkippingLeagueStore(new DbalLeagueStore($connection), new SkippedMembers('leaderboards'));
        $at = new DateTimeImmutable('2026-11-04 12:00 UTC');
        $membership = $store->join('xp', '2026-w45', ResourceReference::of('member', 'ann '), 'bronze', $at, 1);
        $connection->insert(LeaderboardsTables::LEAGUE_TIERS, ['board' => 'xp', 'member' => 'member:ann', 'tier' => 'silver']);

        self::assertFalse($store->settle(new Settlement('xp', '2026-w45', $at, [$membership]), ['member:ann ' => 'silver']));
        self::assertFalse($store->isSettled('xp', '2026-w45'));
    }
}
