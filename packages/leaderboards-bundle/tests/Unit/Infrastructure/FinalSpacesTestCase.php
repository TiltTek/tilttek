<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Tests\Unit\Infrastructure;

use Closure;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\Leaderboards\Appearance;
use Tilttek\Leaderboards\Circle;
use Tilttek\Leaderboards\Contribution;
use Tilttek\Leaderboards\Exclusion;
use Tilttek\Leaderboards\League\Membership;
use Tilttek\Leaderboards\League\Movement;
use Tilttek\Leaderboards\League\Settlement;
use Tilttek\Leaderboards\Measure;
use Tilttek\Leaderboards\Placing;
use Tilttek\Leaderboards\Ranking;
use Tilttek\Leaderboards\Score;
use Tilttek\Leaderboards\Snapshot;
use Tilttek\Leaderboards\Visibility;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\DbalAppearanceStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\DbalExclusionStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\DbalLeadStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\DbalLeagueStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\DbalScoreStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\DbalSnapshotStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\LeaderboardsTables;
use Tilttek\LeaderboardsBundle\Infrastructure\Exception\IdentifierTaken;
use Tilttek\LeaderboardsBundle\Infrastructure\Lead\Lead;

/**
 * Two identifiers that differ by final spaces only, on a database that ignores them: neither reads, replaces nor erases
 * what is the other's.
 */
abstract class FinalSpacesTestCase extends TestCase
{
    protected Connection $connection;

    /**
     * A connection to the tables of the bundle, empty.
     */
    abstract protected function connection(): Connection;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = $this->connection();
    }

    public function testTheAppearanceOfAMemberIsNeverThatOfAnother(): void
    {
        $store = new DbalAppearanceStore($this->connection);
        $named = new Appearance(Visibility::Named);
        $store->choose(self::member('ann'), $named);
        $store->choose(self::member('ann'), $named);
        $store->choose(self::member('bo'), $named);

        self::assertEquals(['member:bo' => $named], $store->of([self::member('ann '), self::member('bo')]));
        $this->assertRefused(static fn () => $store->choose(self::member('ann '), $named));
        $store->choose(self::member('ann '), new Appearance());
        self::assertSame(0, $store->eraseMember(self::member('ann ')));
        self::assertEquals(['member:ann' => $named], $store->of([self::member('ann')]));
        self::assertSame(1, $store->eraseMember(self::member('ann')));
    }

    public function testTheExclusionsOfAMemberAreNeverThoseOfAnother(): void
    {
        $store = new DbalExclusionStore($this->connection);
        $exclusion = new Exclusion(self::member('ann'), 'games', self::at(), self::at('2026-11-20'), 'cheating', self::at());
        $store->save($exclusion);
        $store->save($exclusion);

        $this->assertRefused(static fn () => $store->save(new Exclusion(self::member('ann '), 'games', self::at(), self::at('2026-11-20'), 'cheating', self::at())));
        self::assertSame([], $store->of(self::member('ann ')));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));
        self::assertEquals([$exclusion], $store->of(self::member('ann')));
        self::assertSame(1, $store->eraseMember(self::member('ann')));
    }

    public function testTheLeadsOfAMemberAreNeverThoseOfAnother(): void
    {
        $store = new DbalLeadStore($this->connection);
        $lead = new Lead('games', '2026-11', self::member('ann'), self::at());
        self::assertTrue($store->claim($lead));
        self::assertFalse($store->claim($lead));

        $this->assertRefused(static fn (): bool => $store->claim(new Lead('games', '2026-11', self::member('ann '), self::at())));
        self::assertFalse($store->has('games', '2026-11', self::member('ann ')));
        self::assertSame([], $store->leads(self::member('ann ')));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));
        self::assertTrue($store->has('games', '2026-11', self::member('ann')));
        self::assertEquals([$lead], $store->leads(self::member('ann')));
        self::assertSame(1, $store->eraseMember(self::member('ann')));
    }

    public function testTheLeagueOfAMemberIsNeverThatOfAnother(): void
    {
        $store = new DbalLeagueStore($this->connection);
        $joined = $store->join('games', '2026-46', self::member('ann'), 'bronze', self::at(), 30);
        self::assertEquals($joined, $store->join('games', '2026-46', self::member('ann'), 'bronze', self::at(), 30));

        // Refused in another week too: one tier is kept for the two.
        $this->assertRefused(static fn (): Membership => $store->join('games', '2026-46', self::member('ann '), 'bronze', self::at(), 30));
        $this->assertRefused(static fn (): Membership => $store->join('games', '2026-47', self::member('ann '), 'bronze', self::at(), 30));
        self::assertNull($store->membership('games', '2026-46', self::member('ann ')));

        $store->settle(new Settlement('games', '2026-45', self::at(), [new Membership('games', '2026-46', self::member('ann '), 'bronze', 1, self::at(), Movement::Promoted)]), []);
        self::assertNull($store->membership('games', '2026-46', self::member('ann'))?->movement);
        self::assertTrue($store->settle(new Settlement('games', '2026-46', self::at(), [new Membership('games', '2026-46', self::member('ann'), 'bronze', 1, self::at(), Movement::Promoted)]), ['member:ann' => 'silver']));
        self::assertSame(Movement::Promoted, $store->membership('games', '2026-46', self::member('ann'))?->movement);
        self::assertTrue($store->settle(new Settlement('games', '2026-47', self::at(), []), ['member:ann' => 'gold']));
        $this->assertRefused(static fn (): bool => $store->settle(new Settlement('games', '2026-48', self::at(), []), ['member:ann ' => 'silver']));
        self::assertFalse($store->isSettled('games', '2026-48'));

        self::assertNull($store->tier('games', self::member('ann ')));
        self::assertSame([], $store->tiersOf(self::member('ann ')));
        self::assertSame([], $store->membershipsOf(self::member('ann ')));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));
        self::assertSame('gold', $store->tier('games', self::member('ann')));
        self::assertSame(['games' => 'gold'], $store->tiersOf(self::member('ann')));
        self::assertCount(1, $store->membershipsOf(self::member('ann')));

        // The tier outlives the weeks: alone, it still refuses the other.
        $this->connection->executeStatement('DELETE FROM '.LeaderboardsTables::LEAGUE_MEMBERSHIPS);
        $this->assertRefused(static fn (): Membership => $store->join('games', '2026-49', self::member('ann '), 'bronze', self::at(), 30));
        self::assertSame(1, $store->eraseMember(self::member('ann')));
    }

    public function testTheScoreOfAMemberIsNeverThatOfAnother(): void
    {
        $store = new DbalScoreStore($this->connection);
        $score = self::score('ann', 5);
        $contribution = new Contribution('games', 'ever', self::member('ann'), 'a1', 5, self::at());
        $store->add($contribution);
        $store->save($score);
        $store->save($score);

        $this->assertRefused(static fn () => $store->save(self::score('ann ', 9)));

        foreach ([Measure::Best, Measure::Latest] as $measure) {
            $this->assertRefused(static fn (): bool => $store->keep(self::score('ann ', 9), $measure, new Ranking()));
            self::assertFalse($store->keep($score, $measure, new Ranking()));
        }

        self::assertSame([], $store->contributions('games', 'ever', self::member('ann ')));
        self::assertNull($store->score('games', 'ever', self::member('ann ')));
        self::assertSame([], $store->of(self::member('ann ')));
        $store->delete('games', 'ever', self::member('ann '));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));

        self::assertEquals([$contribution], $store->contributions('games', 'ever', self::member('ann')));
        self::assertEquals($score, $store->score('games', 'ever', self::member('ann')));
        self::assertEquals([$score], $store->of(self::member('ann')));
        self::assertTrue($store->keep(self::score('ann', 6), Measure::Best, new Ranking()));
        self::assertSame(2, $store->eraseMember(self::member('ann')));
    }

    public function testARankingAmongMembersCountsNobodyElse(): void
    {
        $store = new DbalScoreStore($this->connection);
        $bo = self::score('bo', 3);
        $store->save(self::score('ann', 5));
        $store->save($bo);

        $circle = new Circle(self::member('ann '), self::member('bo'));

        self::assertEquals([$bo], $store->top('games', 'ever', 10, new Ranking(), $circle));
        self::assertSame(1, $store->participants('games', 'ever', $circle));
        self::assertSame(0, $store->ahead($bo, new Ranking(), $circle));
        self::assertSame(1, $store->ahead($bo, new Ranking(), new Circle(self::member('ann'), self::member('bo'))));
    }

    public function testThePlacingsOfAMemberAreNeverThoseOfAnother(): void
    {
        $store = new DbalSnapshotStore($this->connection);
        $placing = new Placing('games', '2026-11', self::member('ann'), 1, 5, self::at());
        $store->save(new Snapshot('games', '2026-11', self::at(), 1, [$placing]));

        self::assertSame([], $store->placings(self::member('ann ')));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));
        self::assertEquals([$placing], $store->placings(self::member('ann')));
        self::assertSame(1, $store->eraseMember(self::member('ann')));
    }

    private static function score(string $member, int $value): Score
    {
        return new Score('games', 'ever', self::member($member), $value, self::at());
    }

    /**
     * @param Closure(): mixed $write
     */
    private function assertRefused(Closure $write): void
    {
        try {
            $write();
        } catch (IdentifierTaken $identifierTaken) {
            self::assertStringContainsString('final spaces', $identifierTaken->getMessage());

            return;
        }

        self::fail('The second identifier is refused.');
    }

    private static function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }

    private static function at(string $moment = '2026-11-12 20:00'): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }
}
