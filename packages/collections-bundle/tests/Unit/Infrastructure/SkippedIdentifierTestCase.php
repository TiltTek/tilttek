<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;
use Tilttek\Collections\Daily\Daily;
use Tilttek\Collections\Daily\DailyProjection;
use Tilttek\Collections\Loot\LootProjection;
use Tilttek\Collections\SetCompleted;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\CollectionsTables;
use Tilttek\CollectionsBundle\Infrastructure\Exception\IdentifierTaken;
use Tilttek\CollectionsBundle\Tests\Unit\Fixture\ProjectionKit;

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
        'rarities' => ['common' => 1],
        'items' => ['deckhand' => ['name' => 'Deckhand', 'rarity' => 'common', 'sets' => ['crew', 'sailors']]],
        'sets' => ['crew' => ['name' => 'The crew'], 'sailors' => ['name' => 'The sailors']],
        'daily' => ['enabled' => true, 'verbs' => ['page.viewed'], 'sets' => ['crew']],
        'loot' => ['enabled' => true, 'rules' => [['verb' => 'page.shared', 'chance' => 10_000, 'sets' => ['crew']]]],
    ];

    #[TestWith(['page.viewed'])]
    #[TestWith(['page.shared'])]
    public function testTheProjectionSkipsTheSetsOfTheSecondMemberAndGoesOn(string $verb): void
    {
        $kit = new ProjectionKit($this->connection(), self::CONFIG, DailyProjection::class, LootProjection::class);
        $kit->record('a1', 'member:ann', $verb);
        $kit->record('b1', 'member:ann ', $verb);
        $kit->record('c1', 'member:cam', $verb);

        $rows = $this->kept($kit);

        self::assertSame([
            ['member:ann|crew', 'member:ann|sailors', 'member:cam|crew', 'member:cam|sailors'],
            ['member:ann |deckhand', 'member:ann|deckhand', 'member:cam|deckhand'],
        ], $rows);
        self::assertSame(4, $kit->events->count(SetCompleted::class));
        self::assertSame(['{"member":"member:ann ","set":"crew"}', '{"member":"member:ann ","set":"sailors"}'], $kit->logger->contexts());
        $this->assertClear($kit);

        $kit->rebuild();
        self::assertSame($rows, $this->kept($kit));
        self::assertSame(4, $kit->events->count(SetCompleted::class));
    }

    public function testTheApplicationIsStillRefusedOutsideTheProjections(): void
    {
        $kit = new ProjectionKit($this->connection(), self::CONFIG, DailyProjection::class);
        $kit->record('a1', 'member:ann', 'page.viewed');

        $daily = $kit->container->get(Daily::class);
        self::assertInstanceOf(Daily::class, $daily);

        $this->expectException(IdentifierTaken::class);
        $daily->claim(ResourceReference::of('member', 'ann '), new DateTimeImmutable('2026-11-07 12:00 UTC'));
    }

    /**
     * @return list<list<string>> the sets completed and the copies
     */
    private function kept(ProjectionKit $kit): array
    {
        return [$kit->rows(CollectionsTables::COMPLETIONS, 'member, set_code'), $kit->rows(CollectionsTables::COPIES, 'owner, item')];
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
