<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Override;
use Tilttek\GameShelf\BringableGame;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\CopyStatus;
use Tilttek\GameShelf\Note;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelf\Visibility;
use Tilttek\GameShelfBundle\Domain\Model\CopyRecord;
use Tilttek\GameShelfBundle\Domain\Model\NoteRecord;
use Tilttek\GameShelfBundle\Domain\Model\ShelfRecord;
use Tilttek\GameShelfBundle\Domain\Model\WishRecord;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\DbalShelfStore;

/**
 * What the bundle asks of its tables besides, on SQLite and on each server.
 */
abstract class ShelfRegistryTestCase extends ShelfStoreTestCase
{
    abstract protected function connection(): Connection;

    #[Override]
    protected function store(): DbalShelfStore
    {
        return new DbalShelfStore($this->connection());
    }

    public function testTheChoiceForTheNightsIsKeptApart(): void
    {
        $store = $this->store();
        $store->showAtNights('ada', true);
        self::assertFalse($store->showsAtNights('ada'));

        $shelf = $store->save(new Shelf('ada'));
        $store->save(new Shelf('bob'));
        self::assertFalse($store->showsAtNights('ada'));

        $store->showAtNights('ada', true);
        self::assertSame([true, false], [$store->showsAtNights('ada'), $store->showsAtNights('bob')]);

        $store->save($shelf->withVisibility(Visibility::Public, Visibility::Public));
        self::assertTrue($store->showsAtNights('ada'));

        $store->showAtNights('ada', false);
        self::assertFalse($store->showsAtNights('ada'));
    }

    public function testTheGamesToBringAreThoseOfTheMembersWhoAgreed(): void
    {
        $store = $this->store();
        $store->save(new Shelf('ada', [
            new Copy('box-1', 'go'),
            new Copy('box-2', 'chess', bringable: false),
            new Copy('box-3', 'azul'),
            new Copy('box-4', 'go'),
            new Copy('box-5', 'old', [CopyStatus::PreviouslyOwned]),
            new Copy('box-6', 'late', [CopyStatus::Preordered]),
        ]));
        $store->save(new Shelf('bob', [new Copy('box', 'chess')]));
        $store->save(new Shelf('cleo', [new Copy('box', 'azul')], shelfVisibility: Visibility::Public));

        foreach (['ada', 'bob'] as $member) {
            $store->showAtNights($member, true);
        }

        $given = static fn (array $members, int $limit): array => array_map(
            static fn (BringableGame $game): string => $game->owner.':'.$game->game,
            iterator_to_array($store->bringable(array_values(array_filter($members, is_string(...))), $limit), false),
        );

        self::assertSame(['bob:chess', 'ada:go', 'ada:azul'], $given(['bob', 'nobody', 'cleo', 'ada'], 10));
        self::assertSame(['ada:go', 'ada:azul', 'bob:chess'], $given(['ada', 'bob'], 3));
        self::assertSame(['ada:go', 'ada:azul'], $given(['ada', 'bob'], 2));
        self::assertSame(['bob:chess', 'ada:go'], $given(['bob', 'ada'], 2));
        self::assertSame([], $given([], 2));

        // The names go to the database by parts.
        $crowd = array_map(static fn (int $number): string => 'member-'.$number, range(1, 499));
        self::assertSame(['bob:chess', 'ada:go', 'ada:azul'], $given([...$crowd, 'bob', 'ada'], 10));
    }

    /**
     * Two members own a box of the same identifier, wish the same game and noted it.
     */
    public function testAChangeStaysOnTheShelfOfItsMember(): void
    {
        $store = $this->store();
        $kept = $store->save(new Shelf('bob', self::full()->copies(), self::full()->wishes(), self::full()->notes()));
        $shelf = $store->save(self::full());

        $shelf = $store->save($shelf->withCopy(new Copy('box-1', 'azul', edition: 'Another'))->withoutCopy('box-2')->withNote(new Note('azul', 1))->withNote(new Note('go'))->withoutWish('go'));

        self::assertEquals($shelf, $store->shelf('ada'));
        self::assertEquals($kept, $store->shelf('bob'));
    }

    public function testAShelfDeletedLeavesNoRow(): void
    {
        $store = $this->store();
        $kept = $store->save(self::full());
        $store->save(new Shelf('bob', [new Copy('box', 'chess')]));

        self::assertConflict(static function () use ($store, $kept): void {
            $store->delete($kept->withVersion(2));
        });
        self::assertConflict(static function () use ($store): void {
            $store->delete(new Shelf('cleo', version: 1));
        });
        self::assertEquals($kept, $store->shelf('ada'));

        $store->delete($kept);
        self::assertSame(0, $store->shelf('ada')->version);
        self::assertSame([1, 1, 0, 0], array_map($this->rowsOf(...), [ShelfRecord::TABLE, CopyRecord::TABLE, WishRecord::TABLE, NoteRecord::TABLE]));
    }

    /**
     * More rows than one statement writes, of every type, some of their values null.
     */
    public function testALargeShelfIsWrittenByParts(): void
    {
        $copies = array_map(static fn (int $number): Copy => new Copy('box-'.$number, 'game-'.$number, 0 === $number % 2 ? [CopyStatus::Owned] : [CopyStatus::Preordered], 0 === $number % 3 ? 'French' : null, imported: 0 === $number % 5), range(1, 120));
        $store = $this->store();
        $kept = $store->save(new Shelf('ada', $copies));

        self::assertEquals($kept, $store->shelf('ada'));
    }

    protected function rowsOf(string $table): int
    {
        $count = $this->connection()->createQueryBuilder()->select('COUNT(*)')->from($table)->executeQuery()->fetchOne();
        self::assertIsNumeric($count);

        return (int) $count;
    }
}
