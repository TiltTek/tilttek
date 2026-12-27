<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;
use Tilttek\Progression\ProgressionProjection;
use Tilttek\Progression\ReachedMilestone;
use Tilttek\Progression\Streak\StreakStarted;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\ProgressionTables;
use Tilttek\ProgressionBundle\Tests\Unit\Fixture\ProjectionKit;

/**
 * The projection of the bundle on a database that ignores the spaces that end a text: of two identifiers that differ by
 * them only, the second loses what the first already keeps, the error is logged, and everyone else goes on.
 */
abstract class SkippedIdentifierTestCase extends TestCase
{
    /**
     * @var array<string, mixed>
     */
    protected const array CONFIG = [
        'tracks' => [
            'game' => ['curve' => ['type' => 'linear', 'step' => 100], 'subject' => 'object', 'rules' => ['plays' => ['verbs' => ['game.played'], 'experience' => 10]], 'milestones' => ['known' => ['experience' => 10]]],
            'player' => ['curve' => ['type' => 'linear', 'step' => 100], 'rules' => ['plays' => ['verbs' => ['game.*'], 'experience' => 40]], 'milestones' => ['first' => ['experience' => 40], 'second' => ['experience' => 80]]],
        ],
        'streaks' => ['daily-play' => ['verbs' => ['game.*']], 'daily-win' => ['verbs' => ['game.won']]],
        'store' => 'doctrine',
    ];

    public function testTheProjectionSkipsWhatTheSecondMemberCannotKeepAndGoesOn(): void
    {
        $kit = new ProjectionKit($this->connection(), self::CONFIG, ProgressionProjection::class);
        $kit->record('a1', 'member:ann', 'game.finished', '2026-11-07 12:00');
        $kit->record('b1', 'member:ann ', 'game.finished', '2026-11-07 12:01');
        $kit->record('b2', 'member:ann ', 'game.won', '2026-11-07 12:02');
        $kit->record('c1', 'member:cam', 'game.finished', '2026-11-07 12:03');
        $kit->record('a2', 'member:ann', 'game.finished', '2026-11-08 12:00');

        $rows = $this->kept($kit);

        self::assertSame([
            ['member:ann |player|second', 'member:ann|player|first', 'member:cam|player|first'],
            ['member:ann |daily-win|1', 'member:ann|daily-play|2', 'member:cam|daily-play|1'],
            ['member:ann |b1|40', 'member:ann |b2|40', 'member:ann|a1|40', 'member:ann|a2|40', 'member:cam|c1|40'],
        ], $rows);
        // The second member is offered no reminder for a streak that is not kept.
        self::assertSame(3, $kit->events->count(ReachedMilestone::class));
        self::assertSame(3, $kit->events->count(StreakStarted::class));
        self::assertSame([
            '{"projection":"progression","identifier":"member:ann ","kept":"the milestone \"first\" of the track \"player\""}',
            '{"projection":"progression","identifier":"member:ann ","kept":"the streak \"daily-play\""}',
            '{"projection":"progression","identifier":"member:ann ","kept":"the streak \"daily-play\""}',
            '{"projection":"progression","identifier":"member:ann","kept":"the milestone \"second\" of the track \"player\""}',
        ], $kit->logger->contexts());
        $this->assertClear($kit);

        $kit->rebuild();
        self::assertSame($rows, $this->kept($kit));
        self::assertSame(3, $kit->events->count(ReachedMilestone::class));
        self::assertSame(3, $kit->events->count(StreakStarted::class));
    }

    public function testAMemberWhoseGameIsSkippedKeepsTheirOwnProgression(): void
    {
        $kit = new ProjectionKit($this->connection(), self::CONFIG, ProgressionProjection::class);
        $kit->record('b1', 'member:bo', 'game.played', object: 'game:chess');
        $kit->record('c1', 'member:cam', 'game.played', object: 'game:chess ');

        self::assertSame(['game:chess|game|known', 'member:bo|player|first', 'member:cam|player|first'], $kit->rows(ProgressionTables::MILESTONES, 'subject, track, milestone'));
        self::assertSame(['member:bo|daily-play|1', 'member:cam|daily-play|1'], $kit->rows(ProgressionTables::STATES, 'member, streak, current_run'));
        self::assertSame(['{"projection":"progression","identifier":"game:chess ","kept":"the milestone \"known\" of the track \"game\""}'], $kit->logger->contexts());
    }

    /**
     * @return list<list<string>> the milestones, the streaks and the gains
     */
    private function kept(ProjectionKit $kit): array
    {
        return [
            $kit->rows(ProgressionTables::MILESTONES, 'subject, track, milestone'),
            $kit->rows(ProgressionTables::STATES, 'member, streak, current_run'),
            $kit->rows(ProgressionTables::GAINS, 'subject, activity, amount'),
        ];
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
