<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;
use Tilttek\Badges\BadgeProjection;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\BadgesTables;
use Tilttek\BadgesBundle\Infrastructure\Event\BadgeAwarded;
use Tilttek\BadgesBundle\Tests\Unit\Fixture\ProjectionKit;

/**
 * The projection of the bundle on a database that ignores the spaces that end a text: of two identifiers that differ by
 * them only, the second loses what the first already keeps, the error is logged, and everyone else goes on.
 */
abstract class SkippedIdentifierTestCase extends TestCase
{
    /**
     * @var array<string, mixed>
     */
    protected const array CONFIG = ['badges' => [
        'commenter' => ['name' => 'Commenter', 'repeatable' => true, 'criterion' => ['count' => ['verbs' => ['news.commented'], 'times' => 1]]],
        'reader' => ['name' => 'Reader', 'criterion' => ['count' => ['verbs' => ['news.commented'], 'times' => 2]]],
    ]];

    private const string REFUSED = '{"projection":"badges","member":"member:ann ","badge":"commenter"}';

    public function testTheProjectionSkipsAnAwardOfTheSecondMemberAndGoesOn(): void
    {
        $kit = new ProjectionKit($this->connection(), self::CONFIG, BadgeProjection::class);
        $kit->record('a1', 'member:ann', 'news.commented');
        $kit->record('b1', 'member:ann ', 'news.commented');
        $kit->record('b2', 'member:ann ', 'news.commented');
        $kit->record('c1', 'member:cam', 'news.commented');
        $kit->record('a2', 'member:ann', 'news.commented');

        $rows = $kit->rows(BadgesTables::AWARDS, 'member, badge, number, cause');

        // The second member keeps the badge no one else holds; no number of the other's badge goes to them.
        self::assertSame(['member:ann |reader|1|b2', 'member:ann|commenter|1|a1', 'member:ann|commenter|2|a2', 'member:cam|commenter|1|c1'], $rows);
        self::assertSame(4, $kit->events->count(BadgeAwarded::class));
        self::assertSame([self::REFUSED, self::REFUSED, '{"projection":"badges","member":"member:ann","badge":"reader"}'], $kit->logger->contexts());
        $this->assertClear($kit);

        $kit->rebuild();
        self::assertSame($rows, $kit->rows(BadgesTables::AWARDS, 'member, badge, number, cause'));
        self::assertSame(4, $kit->events->count(BadgeAwarded::class));
    }

    public function testAMemberSkippedForABadgeEarnsTheOthersNumberedFromOne(): void
    {
        $badges = self::CONFIG;
        $badges['badges']['walker'] = ['name' => 'Walker', 'repeatable' => true, 'criterion' => ['count' => ['verbs' => ['news.commented'], 'times' => 1]]];
        $kit = new ProjectionKit($this->connection(), ['badges' => ['commenter' => $badges['badges']['commenter']]], BadgeProjection::class);
        $kit->record('a1', 'member:ann', 'news.commented');
        $kit = new ProjectionKit($kit->connection, $badges, BadgeProjection::class);
        $kit->record('b1', 'member:ann ', 'news.commented');

        self::assertSame(['member:ann |walker|1', 'member:ann|commenter|1'], $kit->rows(BadgesTables::AWARDS, 'member, badge, number'));
        self::assertSame([self::REFUSED], $kit->logger->contexts());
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
