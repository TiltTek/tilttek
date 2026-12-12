<?php

declare(strict_types=1);

namespace Tilttek\Leaderboards\Tests\Unit;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Leaderboards\Boards;
use Tilttek\Leaderboards\Circle;
use Tilttek\Leaderboards\Erasure;
use Tilttek\Leaderboards\Exception\InvalidLeaderboard;
use Tilttek\Leaderboards\Exception\UnknownBoard;
use Tilttek\Leaderboards\Exclusion;
use Tilttek\Leaderboards\Leaderboards;
use Tilttek\Leaderboards\Period\Period;
use Tilttek\Leaderboards\Placing;
use Tilttek\Leaderboards\Row;
use Tilttek\Leaderboards\Standing;
use Tilttek\Leaderboards\Store\InMemoryAppearanceStore;
use Tilttek\Leaderboards\Store\InMemoryExclusionStore;
use Tilttek\Leaderboards\Store\InMemoryScoreStore;
use Tilttek\Leaderboards\Store\InMemorySnapshotStore;
use Tilttek\Leaderboards\Team;
use Tilttek\Leaderboards\Tests\Unit\Fixture\Clock;
use Tilttek\Leaderboards\Tests\Unit\Fixture\Kit;

#[CoversClass(Exclusion::class)]
#[CoversClass(InMemoryExclusionStore::class)]
#[CoversClass(Leaderboards::class)]
#[CoversClass(Erasure::class)]
final class ExclusionTest extends TestCase
{
    public function testAnExcludedMemberLeavesTheRankingAndTheOthersMoveUp(): void
    {
        $kit = $this->played();
        $exclusion = $kit->leaderboards->exclude($this->member('member:3'), 'Games recorded twice', $this->at('2026-11-20 00:00'), 'games');

        self::assertEquals(new Exclusion($this->member('member:3'), 'games', $this->at('2026-11-07 12:00'), $this->at('2026-11-20 00:00'), 'Games recorded twice', $this->at('2026-11-07 12:00')), $exclusion);

        $standing = $kit->leaderboards->standing('games', $this->member('member:1'), limit: 3);
        self::assertSame([[1, 7], [2, 7], [3, 7]], array_map(static fn (Row $row): array => [$row->rank, $row->value], $standing->rows));
        self::assertSame(4, $standing->participants);
        self::assertSame(3, $standing->own?->rank);
        self::assertNull($kit->leaderboards->rank('games', $this->member('member:3')));
        self::assertSame(1, $kit->leaderboards->rank('games', $this->member('member:2'))?->rank);

        // Another board, and another period, are not concerned.
        self::assertSame(1, $kit->leaderboards->rank('shared', $this->member('member:3'))?->rank);
        self::assertSame(2, $kit->leaderboards->rank('games', $this->member('member:2'), '2026-10')?->rank);
        self::assertSame(2, $kit->leaderboards->standing('games', period: '2026-10')->participants);

        $circle = Circle::of('member:3', 'member:1', 'member:5');
        $among = $kit->leaderboards->standing('games', $this->member('member:1'), among: $circle);
        self::assertSame(2, $among->participants);
        self::assertSame(1, $among->own?->rank);
        self::assertSame(2, $kit->leaderboards->rank('games', $this->member('member:1'), among: Circle::of('member:1', 'member:4'))?->rank);
    }

    public function testSeveralExcludedMembersLeaveTheRankingTogether(): void
    {
        $kit = $this->played();
        $kit->leaderboards->exclude($this->member('member:3'), 'Games recorded twice', $this->at('2026-11-20 00:00'), 'games');
        $kit->leaderboards->exclude($this->member('member:5'), 'Shared account', $this->at('2026-11-20 00:00'), 'games');

        $standing = $kit->leaderboards->standing('games', limit: 2);
        self::assertSame([[1, 7], [2, 7]], array_map(static fn (Row $row): array => [$row->rank, $row->value], $standing->rows));
        self::assertSame(3, $standing->participants);
        // Only the excluded members ranked before move the member up: member:5 ranks after.
        self::assertSame(3, $kit->leaderboards->rank('games', $this->member('member:1'))?->rank);
    }

    public function testTheSnapshotsLeaveTheExcludedMembersOut(): void
    {
        $kit = $this->played();
        $kit->leaderboards->exclude($this->member('member:2'), 'Points bought', $this->at('2026-11-10 00:00'), 'games', $this->at('2026-11-01 00:00'));
        $kit->clock->set('2026-12-01 06:00 UTC');

        $snapshot = $kit->leaderboards->snapshot('games', '2026-11');

        self::assertSame(['member:3', 'member:4', 'member:1'], array_map(static fn (Placing $placing): string => $placing->member->toString(), $snapshot->placings));
        self::assertSame([1, 2, 3], array_map(static fn (Placing $placing): int => $placing->rank, $snapshot->placings));
        self::assertSame(4, $snapshot->participants);
    }

    public function testAMemberExcludedAfterTheSnapshotLeavesItsReadings(): void
    {
        $kit = $this->played();
        $kit->clock->set('2026-12-01 06:00 UTC');
        $kit->leaderboards->snapshot('shared', '2026-11');
        $kit->leaderboards->snapshot('games', '2026-11');
        $kit->leaderboards->exclude($this->member('member:2'), 'Points bought', $this->at('2026-11-30 00:00'), null, $this->at('2026-11-15 00:00'));

        $shared = $kit->leaderboards->frozen('shared', '2026-11', $this->member('member:4'));
        self::assertInstanceOf(Standing::class, $shared);
        self::assertSame([[1, 9], [2, 7], [2, 7]], array_map(static fn (Row $row): array => [$row->rank, $row->value], $shared->rows));
        self::assertSame(4, $shared->participants);
        self::assertSame(2, $shared->own?->rank);

        $games = $kit->leaderboards->frozen('games', '2026-11', $this->member('member:1'));
        self::assertInstanceOf(Standing::class, $games);
        self::assertSame([[1, 9], [2, 7]], array_map(static fn (Row $row): array => [$row->rank, $row->value], $games->rows));
        self::assertNull($kit->leaderboards->frozen('games', '2026-11', $this->member('member:2'))?->own);
    }

    public function testAnExcludedMemberHoldsNoTitleAndCountsForNoTeam(): void
    {
        $kit = new Kit(Boards::fromArray([
            'games' => ['measure' => 'total', 'verbs' => ['game.played'], 'period' => 'month', 'title' => ['name' => 'champion', 'threshold' => 5, 'leader' => true]],
        ]));
        $kit->record('k1', 'member:1', 'game.played', '2026-11-03 10:00', 9);
        $kit->record('k2', 'member:2', 'game.played', '2026-11-03 10:00', 7);
        $kit->clock->set('2026-11-07 12:00 UTC');

        self::assertSame(['champion'], $kit->leaderboards->titles($this->member('member:1')));
        self::assertFalse($kit->leaderboards->holds('games', $this->member('member:2')));

        $kit->leaderboards->exclude($this->member('member:1'), 'Shared account', $this->at('2026-12-01 00:00'));

        self::assertSame([], $kit->leaderboards->titles($this->member('member:1')));
        self::assertTrue($kit->leaderboards->holds('games', $this->member('member:2')));
        self::assertSame(7, $kit->leaderboards->teams('games', [new Team('red', Circle::of('member:1', 'member:2'))])[0]->score);

        $lifted = $kit->leaderboards->lift($this->member('member:1'));
        self::assertEquals([$this->at('2026-11-07 12:00')], array_map(static fn (Exclusion $exclusion): ?DateTimeImmutable => $exclusion->liftedAt, $lifted));
        self::assertSame(['champion'], $kit->leaderboards->titles($this->member('member:1')));
        self::assertSame(16, $kit->leaderboards->teams('games', [new Team('red', Circle::of('member:1', 'member:2'))])[0]->score);
    }

    public function testExclusionsAreLiftedByBoardAndKeptAsAJournal(): void
    {
        $kit = $this->played();
        $kit->leaderboards->exclude($this->member('member:3'), 'Every board', $this->at('2026-11-20 00:00'));
        $kit->leaderboards->exclude($this->member('member:3'), 'Games only', $this->at('2026-11-20 00:00'), 'games');
        $kit->leaderboards->exclude($this->member('member:3'), 'Later', $this->at('2026-12-20 00:00'), 'games', $this->at('2026-12-01 00:00'));
        $kit->leaderboards->exclude($this->member('member:3'), 'Earlier', $this->at('2026-10-20 00:00'), 'shared', $this->at('2026-10-01 00:00'));
        $kit->clock->set('2026-11-08 12:00 UTC');

        self::assertSame(['Games only', 'Later'], array_map(static fn (Exclusion $exclusion): string => $exclusion->reason, $kit->leaderboards->lift($this->member('member:3'), 'games')));
        self::assertNull($kit->leaderboards->rank('games', $this->member('member:3')));
        self::assertSame(['Earlier', 'Every board'], array_map(static fn (Exclusion $exclusion): string => $exclusion->reason, $kit->leaderboards->lift($this->member('member:3'))));
        self::assertSame(1, $kit->leaderboards->rank('games', $this->member('member:3'))?->rank);
        self::assertSame([], $kit->leaderboards->lift($this->member('member:3')));
        self::assertSame(['Earlier', 'Every board', 'Games only', 'Later'], array_map(static fn (Exclusion $exclusion): string => $exclusion->reason, $kit->leaderboards->exclusions($this->member('member:3'))));
        self::assertSame([
            'board' => null,
            'from' => '2026-11-07T12:00:00+00:00',
            'until' => '2026-11-20T00:00:00+00:00',
            'reason' => 'Every board',
            'recorded_at' => '2026-11-07T12:00:00+00:00',
            'lifted_at' => '2026-11-08T12:00:00+00:00',
        ], $kit->leaderboards->export($this->member('member:3'))['exclusions'][1]);
        self::assertTrue($kit->leaderboards->exclusions($this->member('member:3'))[0]->isLifted());

        $erasure = $kit->leaderboards->erase($this->member('member:3'));
        self::assertSame(4, $erasure->exclusions);
        self::assertSame([], $kit->leaderboards->exclusions($this->member('member:3')));
        self::assertSame([], $kit->exclusions->concerning('games'));
    }

    public function testAnExclusionCoversThePeriodsItOverlaps(): void
    {
        $exclusion = new Exclusion($this->member('member:1'), 'games', $this->at('2026-11-10 00:00'), $this->at('2026-11-20 00:00'), 'r', $this->at('2026-11-10 00:00'));
        $now = $this->at('2026-11-15 00:00');

        self::assertTrue($exclusion->covers(new Period('november', $this->at('2026-11-01 00:00'), $this->at('2026-12-01 00:00')), $now));
        self::assertFalse($exclusion->covers(new Period('before', $this->at('2026-11-01 00:00'), $this->at('2026-11-10 00:00')), $now));
        self::assertTrue($exclusion->covers(new Period('last', $this->at('2026-11-01 00:00'), $this->at('2026-11-10 00:00:01')), $now));
        self::assertFalse($exclusion->covers(new Period('after', $this->at('2026-11-20 00:00'), $this->at('2026-11-30 00:00')), $now));
        self::assertTrue($exclusion->covers(new Period('first', $this->at('2026-11-19 23:59:59'), $this->at('2026-11-30 00:00')), $now));
        self::assertTrue($exclusion->covers(Period::ever(), $now));
        self::assertFalse($exclusion->covers(Period::ever(), $this->at('2026-11-20 00:00')));
        self::assertFalse($exclusion->covers(Period::ever(), $this->at('2026-11-09 23:59:59')));
        self::assertTrue($exclusion->appliesTo('games'));
        self::assertFalse($exclusion->appliesTo('shared'));

        self::assertTrue($exclusion->isInForceAt($this->at('2026-11-10 00:00')));
        self::assertFalse($exclusion->isLifted());
        self::assertNull($exclusion->toArray()['lifted_at']);
        self::assertSame(0, new Erasure()->exclusions);

        $lifted = $exclusion->lift($this->at('2026-11-12 00:00'));
        self::assertEquals($this->at('2026-11-12 00:00'), $lifted->liftedAt);
        self::assertFalse($lifted->isInForceAt($now));
        self::assertFalse($lifted->covers(Period::ever(), $now));
        self::assertFalse($lifted->covers(new Period('november', $this->at('2026-11-01 00:00'), $this->at('2026-12-01 00:00')), $now));
    }

    /**
     * @return iterable<string, array{string, string, ?string, string}>
     */
    public static function refusals(): iterable
    {
        yield 'no reason' => ['  ', '2026-11-20 00:00', null, 'The reason of an exclusion is 1 to 500 characters, without control characters.'];
        yield 'reason too long' => [str_repeat('é', 501), '2026-11-20 00:00', null, 'The reason of an exclusion is 1 to 500 characters, without control characters.'];
        yield 'invalid UTF-8' => ["Cheat\xC3(", '2026-11-20 00:00', null, 'The reason of an exclusion is 1 to 500 characters, without control characters.'];
        yield 'control character' => ["Cheat\x07", '2026-11-20 00:00', null, 'The reason of an exclusion is 1 to 500 characters, without control characters.'];
        yield 'ends before it starts' => ['r', '2026-11-07 12:00', null, 'An exclusion ends after it starts.'];
        yield 'board name' => ['r', '2026-11-20 00:00', 'Games', '"Games" is not a board name'];
    }

    #[DataProvider('refusals')]
    public function testAnInvalidExclusionIsRefused(string $reason, string $until, ?string $board, string $message): void
    {
        $this->expectException(InvalidLeaderboard::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Exclusion($this->member('member:1'), $board, $this->at('2026-11-07 12:00'), $this->at($until), $reason, $this->at('2026-11-07 12:00'));
    }

    public function testAReasonOfFiveHundredCharactersWithLinesIsKept(): void
    {
        $reason = str_repeat('é', 498)."\n\t";

        self::assertSame($reason, new Exclusion($this->member('member:1'), null, $this->at('2026-11-07 12:00'), $this->at('2026-11-08 12:00'), $reason, $this->at('2026-11-07 12:00'))->reason);
    }

    public function testAnExclusionNeedsTheStoreAndAKnownBoard(): void
    {
        $kit = $this->played();

        try {
            $kit->leaderboards->exclude($this->member('member:1'), 'r', $this->at('2026-11-20 00:00'), 'nope');
            self::fail('Expected an unknown board.');
        } catch (UnknownBoard) {
            self::assertSame([], $kit->leaderboards->exclusions($this->member('member:1')));
        }

        $bare = new Leaderboards($kit->boards, new InMemoryScoreStore(), new InMemorySnapshotStore(), new InMemoryAppearanceStore(), new Clock('2026-11-07 12:00 UTC'));
        self::assertSame([], $bare->exclusions($this->member('member:1')));
        self::assertSame([], $bare->lift($this->member('member:1')));
        self::assertSame(0, $bare->erase($this->member('member:1'))->exclusions);

        $this->expectExceptionMessageIsOrContains('The leaderboards are not given their exclusions.');
        $bare->exclude($this->member('member:1'), 'r', $this->at('2026-11-20 00:00'));
    }

    /**
     * Five members' games in November — member:3 at 9, then three at 7, member:2 and member:4 reached at the same
     * moment — and two in October.
     */
    private function played(): Kit
    {
        $kit = new Kit(Boards::fromArray([
            'games' => ['measure' => 'total', 'verbs' => ['game.played'], 'period' => 'month', 'snapshot_size' => 3],
            'shared' => ['measure' => 'total', 'verbs' => ['game.played'], 'period' => 'month', 'ties' => 'shared', 'snapshot_size' => 4],
        ]));
        $kit->record('k1', 'member:1', 'game.played', '2026-11-03 10:00', 7);
        $kit->record('k2', 'member:4', 'game.played', '2026-11-02 10:00', 7);
        $kit->record('k3', 'member:2', 'game.played', '2026-11-02 10:00', 7);
        $kit->record('k4', 'member:5', 'game.played', '2026-11-01 10:00', 2);
        $kit->record('k5', 'member:3', 'game.played', '2026-11-05 10:00', 9);
        $kit->record('k6', 'member:1', 'game.played', '2026-10-02 10:00', 3);
        $kit->record('k7', 'member:2', 'game.played', '2026-10-02 10:00', 3);
        $kit->clock->set('2026-11-07 12:00 UTC');

        return $kit;
    }

    private function member(string $member): ResourceReference
    {
        return ResourceReference::fromString($member);
    }

    private function at(string $moment): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }
}
