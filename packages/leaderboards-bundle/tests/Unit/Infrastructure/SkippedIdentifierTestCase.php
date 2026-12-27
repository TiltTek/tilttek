<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;
use Tilttek\Leaderboards\LeaderboardProjection;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\LeaderboardsTables;
use Tilttek\LeaderboardsBundle\Infrastructure\Event\TopReached;
use Tilttek\LeaderboardsBundle\Tests\Unit\Fixture\ProjectionKit;

/**
 * The projection of the bundle on a database that ignores the spaces that end a text: of two identifiers that differ by
 * them only, the second loses what the first already keeps, the error is logged, and everyone else goes on.
 */
abstract class SkippedIdentifierTestCase extends TestCase
{
    /**
     * @var array<string, mixed>
     */
    protected const array CONFIG = ['boards' => [
        'games' => ['measure' => 'total', 'verbs' => ['game.*']],
        'weekly' => ['measure' => 'total', 'verbs' => ['game.*'], 'period' => 'week', 'league' => ['tiers' => ['bronze', 'silver']]],
        'wins' => ['measure' => 'total', 'verbs' => ['game.won']],
    ]];

    public function testTheProjectionSkipsWhatTheSecondMemberCannotKeepAndGoesOn(): void
    {
        $kit = new ProjectionKit($this->connection(), self::CONFIG, LeaderboardProjection::class);
        $kit->record('a1', 'member:ann', 'game.played', '2026-11-04 12:00');
        $kit->record('b1', 'member:ann ', 'game.won', '2026-11-04 12:01');
        $kit->record('c1', 'member:cam', 'game.won', '2026-11-04 12:02');
        $kit->record('a2', 'member:ann', 'game.played', '2026-11-04 12:03');

        $rows = $this->kept($kit);

        self::assertSame([
            ['member:ann |wins|1', 'member:ann|games|2', 'member:ann|weekly|2', 'member:cam|games|1', 'member:cam|weekly|1', 'member:cam|wins|1'],
            ['member:ann|weekly|bronze', 'member:cam|weekly|bronze'],
        ], $rows);
        self::assertSame([
            '{"projection":"leaderboards","member":"member:ann ","kept":"the score on the board \"games\""}',
            '{"projection":"leaderboards","member":"member:ann ","kept":"the score on the board \"weekly\""}',
            '{"projection":"leaderboards","member":"member:ann ","kept":"the place in the league of the board \"weekly\""}',
        ], $kit->logger->contexts());
        $this->assertClear($kit);

        $kit->rebuild();
        self::assertSame($rows, $this->kept($kit));
    }

    public function testARebuildOfAPeriodGoesOnPastTheSecondMember(): void
    {
        $kit = new ProjectionKit($this->connection(), self::CONFIG, LeaderboardProjection::class);
        $kit->record('a1', 'member:ann', 'game.played', '2026-10-01 12:00');
        $kit->record('b1', 'member:ann ', 'game.played', '2026-10-02 12:00');
        $kit->record('b2', 'member:ann ', 'game.played', '2026-11-04 12:00');
        $kit->record('c1', 'member:cam', 'game.played', '2026-11-04 12:01');

        $rows = $this->kept($kit);

        $kit->rebuild(new DateTimeImmutable('2026-11-01 UTC'));
        self::assertSame($rows, $this->kept($kit));
    }

    public function testASlidingWindowGoesOnPastTheSecondMember(): void
    {
        $kit = new ProjectionKit($this->connection(), ['boards' => ['recent' => ['measure' => 'total', 'verbs' => ['game.*'], 'period' => 'window', 'window' => 7]]], LeaderboardProjection::class);

        foreach (['2026-11-01', '2026-11-05'] as $day) {
            $kit->record('a-'.$day, 'member:ann', 'game.played', $day.' 12:00');
            $kit->record('b-'.$day, 'member:ann ', 'game.played', $day.' 12:01');
            $kit->record('c-'.$day, 'member:cam', 'game.played', $day.' 12:02');
        }

        $projection = $kit->container->get(LeaderboardProjection::class);
        self::assertInstanceOf(LeaderboardProjection::class, $projection);
        self::assertSame(3, $projection->slide(new DateTimeImmutable('2026-11-09 UTC')));
        self::assertSame(['member:ann|1', 'member:cam|1'], $kit->rows(LeaderboardsTables::SCORES, 'member, score'));
    }

    public function testAWeekFromBeforeTheRefusalLeavesTheProjectionGoingOn(): void
    {
        $connection = $this->connection();
        $kit = new ProjectionKit($connection, self::CONFIG, LeaderboardProjection::class);
        $kit->record('b1', 'member:ann ', 'game.played', '2026-10-28 12:00');

        $connection->insert(LeaderboardsTables::LEAGUE_TIERS, ['board' => 'weekly', 'member' => 'member:ann', 'tier' => 'silver']);
        $kit->record('c1', 'member:cam', 'game.played', '2026-11-04 12:00');

        self::assertSame(['{"projection":"leaderboards","board":"weekly","week":"2026-w44"}'], $kit->logger->contexts());
        self::assertStringContainsString('left the week "{week}" of the league "{board}" to be settled', $kit->logger->lines[0][1]);
        self::assertSame(LogLevel::ERROR, $kit->logger->lines[0][0]);
        self::assertSame(['member:ann |2026-w44', 'member:cam|2026-w45'], $kit->rows(LeaderboardsTables::LEAGUE_MEMBERSHIPS, 'member, week'));
        self::assertSame(['member:ann|silver'], $kit->rows(LeaderboardsTables::LEAGUE_TIERS, 'member, tier'));
    }

    public function testNoLeadIsToldOfAScoreSkipped(): void
    {
        $kit = new ProjectionKit($this->connection(), [...self::CONFIG, 'celebration' => ['celebrate_on' => 'score_change']], LeaderboardProjection::class);
        $kit->record('a1', 'member:ann', 'game.played');
        $kit->record('b1', 'member:ann ', 'game.played');
        $kit->record('b2', 'member:ann ', 'game.played');
        self::assertSame(0, $kit->events->count(TopReached::class));

        $kit->record('c1', 'member:cam', 'game.won');
        $kit->record('c2', 'member:cam', 'game.won');
        self::assertSame(2, $kit->events->count(TopReached::class));
        self::assertCount(6, $kit->logger->lines);
    }

    /**
     * @return list<list<string>> the scores and the league
     */
    private function kept(ProjectionKit $kit): array
    {
        return [$kit->rows(LeaderboardsTables::SCORES, 'member, board, score'), $kit->rows(LeaderboardsTables::LEAGUE_MEMBERSHIPS, 'member, board, tier')];
    }

    /**
     * A connection to the tables of the bundle, empty.
     */
    abstract protected function connection(): Connection;

    private function assertClear(ProjectionKit $kit): void
    {
        foreach ($kit->logger->lines as [$level, $message]) {
            self::assertSame(LogLevel::ERROR, $level);
            self::assertStringContainsString('differs by final spaces only', $message);
            self::assertStringContainsString('rebuild the projection', $message);
        }
    }
}
