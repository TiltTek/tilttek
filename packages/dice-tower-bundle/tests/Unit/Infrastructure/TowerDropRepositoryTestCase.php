<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Override;
use PHPUnit\Framework\TestCase;
use Tilttek\DiceTowerBundle\Domain\Contract\TowerDropRepository;
use Tilttek\DiceTowerBundle\Domain\Model\TowerDrop;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\Tower;

/**
 * What every log of the towers does: give each drop the next position of its table, never one given before, read a
 * table's drops after a position or its last ones in order, find one, erase a roller's, and renew a table's topic.
 */
abstract class TowerDropRepositoryTestCase extends TestCase
{
    private string $timeZone;

    #[Override]
    protected function setUp(): void
    {
        $this->timeZone = date_default_timezone_get();
    }

    #[Override]
    protected function tearDown(): void
    {
        date_default_timezone_set($this->timeZone);
    }

    public function testEachDropIsKeptAfterTheLastOneOfItsTable(): void
    {
        $repository = $this->repository();
        $first = $repository->append(Tower::table(), 'aaaa', Tower::member(), new DateTimeImmutable('2026-11-12T20:00:00Z'));
        $other = $repository->append(Tower::table('8'), 'bbbb', null, new DateTimeImmutable('2026-11-12T20:01:00Z'));
        $second = $repository->append(Tower::table(), 'cccc', null, new DateTimeImmutable('2026-11-12T20:02:00Z'));
        $this->clear();

        self::assertSame([1, 1, 2], [$first->position(), $other->position(), $second->position()]);
        $found = $repository->at(Tower::table(), 1);
        self::assertNotNull($found);
        self::assertSame([1, 'table:7', 'aaaa', 'member:1', '2026-11-12 20:00:00'], [$found->position(), $found->table()->toString(), $found->roll(), $found->roller()?->toString(), $found->droppedAt()->format('Y-m-d H:i:s')]);
        $foundAtTheOtherTable = $repository->at(Tower::table('8'), 1);
        self::assertNotNull($foundAtTheOtherTable);
        self::assertSame(['bbbb', null], [$foundAtTheOtherTable->roll(), $foundAtTheOtherTable->roller()]);
        self::assertNull($repository->at(Tower::table('8'), 2));
    }

    public function testTheDateOfADropIsReadBackInUtcWhateverPhpsTimeZone(): void
    {
        date_default_timezone_set('America/Toronto');
        $repository = $this->repository();
        // 01:30 comes twice in Toronto that night: only UTC tells the two apart.
        $dropped = $repository->append(Tower::table(), 'aaaa', null, new DateTimeImmutable('2026-11-01T01:30:00-05:00'));
        $this->clear();
        date_default_timezone_set('Asia/Tokyo');

        self::assertSame('2026-11-01 06:30:00 UTC', $dropped->droppedAt()->format('Y-m-d H:i:s e'));
        self::assertSame('2026-11-01 06:30:00 UTC', $repository->at(Tower::table(), 1)?->droppedAt()->format('Y-m-d H:i:s e'));
    }

    public function testAnErasedDropsPositionIsNeverGivenAgain(): void
    {
        $repository = $this->repository();
        $repository->append(Tower::table(), 'aaaa', null, new DateTimeImmutable('2026-11-12T20:00:00Z'));
        $repository->append(Tower::table(), 'bbbb', Tower::member(), new DateTimeImmutable('2026-11-12T20:00:00Z'));
        $repository->eraseRoller(Tower::member());
        $this->clear();

        self::assertSame(3, $repository->append(Tower::table(), 'cccc', null, new DateTimeImmutable('2026-11-12T20:00:00Z'))->position());
    }

    public function testATablesTopicIsRenewedApartFromItsPositions(): void
    {
        $repository = $this->repository();

        self::assertSame(0, $repository->generation(Tower::table()));
        self::assertSame(1, $repository->renew(Tower::table()));
        self::assertSame(1, $repository->append(Tower::table(), 'aaaa', null, new DateTimeImmutable('2026-11-12T20:00:00Z'))->position());
        self::assertSame(2, $repository->renew(Tower::table()));
        self::assertSame(2, $repository->append(Tower::table(), 'bbbb', null, new DateTimeImmutable('2026-11-12T20:00:00Z'))->position());
        $this->clear();

        self::assertSame(2, $repository->generation(Tower::table()));
        self::assertSame(0, $repository->generation(Tower::table('8')));
        self::assertSame(1, $repository->append(Tower::table('8'), 'cccc', null, new DateTimeImmutable('2026-11-12T20:00:00Z'))->position());
        self::assertSame(1, $repository->renew(Tower::table('8')));
    }

    public function testATablesDropsAreReadInOrder(): void
    {
        $repository = $this->repository();
        $positions = [];

        foreach (range(1, 6) as $index) {
            $positions[] = $repository->append(Tower::table(), \sprintf('roll%d', $index), null, new DateTimeImmutable('2026-11-12T20:00:00Z'))->position();
            $repository->append(Tower::table('8'), 'other', null, new DateTimeImmutable('2026-11-12T20:00:00Z'));
        }

        $this->clear();

        self::assertSame(['roll4', 'roll5', 'roll6'], $this->rolls($repository->latest(Tower::table(), 3)));
        self::assertSame(['roll1', 'roll2', 'roll3', 'roll4', 'roll5', 'roll6'], $this->rolls($repository->latest(Tower::table(), 10)));
        self::assertSame(['roll3', 'roll4'], $this->rolls($repository->after(Tower::table(), $positions[1], 2)));
        self::assertSame(['roll6'], $this->rolls($repository->after(Tower::table(), $positions[4], 5)));
        self::assertSame([], $repository->after(Tower::table(), $positions[5], 5));
        self::assertSame([], $repository->latest(Tower::table('9'), 5));
    }

    public function testARollersDropsAreErased(): void
    {
        $repository = $this->repository();
        $repository->append(Tower::table(), 'mine', Tower::member(), new DateTimeImmutable('2026-11-12T20:00:00Z'));
        $repository->append(Tower::table('8'), 'mine too', Tower::member(), new DateTimeImmutable('2026-11-12T20:00:00Z'));
        $repository->append(Tower::table(), 'theirs', Tower::member('2'), new DateTimeImmutable('2026-11-12T20:00:00Z'));
        $repository->append(Tower::table(), 'nobody', null, new DateTimeImmutable('2026-11-12T20:00:00Z'));

        self::assertSame(2, $repository->eraseRoller(Tower::member()));
        $this->clear();
        self::assertSame(['theirs', 'nobody'], $this->rolls($repository->latest(Tower::table(), 10)));
        self::assertSame([], $repository->latest(Tower::table('8'), 10));
        self::assertSame(0, $repository->eraseRoller(Tower::member()));
    }

    abstract protected function repository(): TowerDropRepository;

    protected function clear(): void
    {
    }

    /**
     * @param list<TowerDrop> $drops
     *
     * @return list<string>
     */
    private function rolls(array $drops): array
    {
        return array_map(static fn (TowerDrop $drop): string => $drop->roll(), $drops);
    }
}
