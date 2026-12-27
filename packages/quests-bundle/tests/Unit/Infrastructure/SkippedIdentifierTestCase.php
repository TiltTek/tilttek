<?php

declare(strict_types=1);

namespace Tilttek\QuestsBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;
use Tilttek\Quests\Enrolment;
use Tilttek\Quests\QuestCompleted;
use Tilttek\Quests\QuestProjection;
use Tilttek\Quests\Store\EnrolmentStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\QuestsTables;
use Tilttek\QuestsBundle\Tests\Unit\Fixture\ProjectionKit;

/**
 * The projection of the bundle on a database that ignores the spaces that end a text: of two identifiers that differ by
 * them only, the second loses what the first already keeps, the error is logged, and everyone else goes on.
 */
abstract class SkippedIdentifierTestCase extends TestCase
{
    /**
     * @var array<string, mixed>
     */
    protected const array CONFIG = ['quests' => [
        'raid' => ['kind' => 'team', 'admission' => 'accept', 'steps' => [['code' => 'go', 'verbs' => ['raid.done']]]],
        'raider' => ['steps' => [['code' => 'go', 'verbs' => ['raid.done']]]],
        'walk' => ['steps' => [['code' => 'go', 'verbs' => ['walk.done']]]],
        'stroll' => ['after' => 'walk', 'steps' => [['code' => 'go', 'verbs' => ['walk.done']]]],
        'march' => ['steps' => [['code' => 'go', 'verbs' => ['walk.done'], 'count' => 2]]],
    ]];

    private const string REFUSED = '{"projection":"quests","subject":"member:ann ","quest":"walk"}';

    public function testTheProjectionSkipsACompletionOfTheSecondMemberAndGoesOn(): void
    {
        $kit = new ProjectionKit($this->connection(), self::CONFIG, QuestProjection::class);
        $kit->record('a1', 'member:ann', 'walk.done', '2026-11-07 12:00');
        $kit->record('b1', 'member:ann ', 'walk.done', '2026-11-07 12:01');
        $kit->record('b2', 'member:ann ', 'walk.done', '2026-11-07 12:02');
        $kit->record('c1', 'member:cam', 'walk.done', '2026-11-07 12:03');

        $rows = $kit->rows(QuestsTables::COMPLETIONS, 'subject, quest, activity');

        self::assertSame(['member:ann |march|b2', 'member:ann|stroll|a1', 'member:ann|walk|a1', 'member:cam|stroll|c1', 'member:cam|walk|c1'], $rows);
        self::assertSame(5, $kit->events->count(QuestCompleted::class));
        self::assertSame([self::REFUSED, self::REFUSED], $kit->logger->contexts());
        $this->assertClear($kit);

        $kit->rebuild();
        self::assertSame($rows, $kit->rows(QuestsTables::COMPLETIONS, 'subject, quest, activity'));
        self::assertSame(5, $kit->events->count(QuestCompleted::class));
    }

    public function testAMemberOfASkippedTeamKeepsTheirOwnQuests(): void
    {
        $kit = new ProjectionKit($this->connection(), self::CONFIG, QuestProjection::class);
        $enrolments = $kit->container->get(EnrolmentStore::class);
        self::assertInstanceOf(EnrolmentStore::class, $enrolments);
        $at = new DateTimeImmutable('2026-11-01 UTC');
        $enrolments->save(new Enrolment('raid', ResourceReference::of('member', 'bo'), $at, ResourceReference::of('team', 'red')));
        $enrolments->save(new Enrolment('raid', ResourceReference::of('member', 'cam'), $at, ResourceReference::of('team', 'red ')));

        $kit->record('b1', 'member:bo', 'raid.done');
        $kit->record('c1', 'member:cam', 'raid.done');

        self::assertSame(['member:bo|raider|b1', 'member:cam|raider|c1', 'team:red|raid|b1'], $kit->rows(QuestsTables::COMPLETIONS, 'subject, quest, activity'));
        self::assertSame(['{"projection":"quests","subject":"team:red ","quest":"raid"}'], $kit->logger->contexts());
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
