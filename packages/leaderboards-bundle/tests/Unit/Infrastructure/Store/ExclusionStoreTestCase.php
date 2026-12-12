<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Tests\Unit\Infrastructure\Store;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\Leaderboards\Exclusion;
use Tilttek\Leaderboards\Store\ExclusionStore;

/**
 * The contract every exclusion store passes: extend it with the store to test.
 */
abstract class ExclusionStoreTestCase extends TestCase
{
    abstract protected function store(): ExclusionStore;

    public function testAnExclusionIsKeptPerMemberBoardAndStart(): void
    {
        $store = $this->store();
        $games = self::exclusion('member:1', 'games', '2026-11-10 00:00');
        $busy = self::exclusion('member:1', 'busy', '2026-11-10 00:00');
        $every = self::exclusion('member:1', null, '2026-11-10 00:00');
        $earlier = self::exclusion('member:1', 'shared', '2026-11-01 00:00');
        $other = self::exclusion('member:2', 'games', '2026-11-05 00:00');

        foreach ([$games, $busy, $every, $earlier, $other] as $exclusion) {
            $store->save($exclusion);
        }

        self::assertEquals([$earlier, $every, $busy, $games], $store->of(ResourceReference::fromString('member:1')));

        $lifted = $games->lift(new DateTimeImmutable('2026-11-12 00:00 UTC'));
        $store->save($lifted);
        self::assertEquals([$earlier, $every, $busy, $lifted], $store->of(ResourceReference::fromString('member:1')));
        self::assertEqualsCanonicalizing([$every, $lifted, $other], $store->concerning('games'));
        self::assertEqualsCanonicalizing([$every, $earlier], $store->concerning('shared'));
        self::assertEquals([$every], $store->concerning('streak'));
        self::assertSame([], $store->of(ResourceReference::fromString('member:3')));
    }

    public function testAMemberIsErased(): void
    {
        $store = $this->store();
        $store->save(self::exclusion('member:1', 'games', '2026-11-10 00:00'));
        $store->save(self::exclusion('member:1', null, '2026-11-10 00:00'));
        $store->save(self::exclusion('member:2', 'games', '2026-11-10 00:00'));

        self::assertSame(2, $store->eraseMember(ResourceReference::fromString('member:1')));
        self::assertSame([], $store->of(ResourceReference::fromString('member:1')));
        self::assertCount(1, $store->concerning('games'));
    }

    protected static function exclusion(string $member, ?string $board, string $from): Exclusion
    {
        $start = new DateTimeImmutable($from.' UTC');

        return new Exclusion(ResourceReference::fromString($member), $board, $start, $start->modify('+10 days'), 'Irregular gains on '.($board ?? 'every board'), $start);
    }
}
