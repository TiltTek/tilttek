<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Infrastructure\Doctrine;

use PHPUnit\Framework\TestCase;
use Tilttek\GameShelf\Contract\ShelfStore;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\CopyStatus;
use Tilttek\GameShelf\Exception\ShelfConflict;
use Tilttek\GameShelf\Note;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelf\Visibility;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelf\WishKind;
use Tilttek\GameShelf\WishLevel;

/**
 * What the library asks of a store, checked on its own store in memory as on the tables.
 */
abstract class ShelfStoreTestCase extends TestCase
{
    abstract protected function store(): ShelfStore;

    public function testAMemberWithoutAShelfHasAnEmptyOne(): void
    {
        self::assertEquals(new Shelf('ada'), $this->store()->shelf('ada'));
    }

    public function testAShelfIsReadAsItWasKept(): void
    {
        $store = $this->store();
        $full = self::full();
        $kept = $store->save($full);

        self::assertEquals($full->withVersion(1), $kept);
        self::assertEquals($kept, $store->shelf('ada'));
        self::assertEquals(new Shelf('bob'), $store->shelf('bob'));

        $shown = $store->save($kept->withVisibility(Visibility::Private, Visibility::Private));
        self::assertEquals([$shown, 2], [$store->shelf('ada'), $shown->version]);
    }

    public function testEachPartIsChangedInItsOrder(): void
    {
        $store = $this->store();
        $shelf = $store->save(self::full());
        $shelf = $store->save($shelf->withoutCopy('box-2')->withCopy(new Copy('box-4', 'go'))->withCopy(new Copy('box-1', 'azul', [CopyStatus::PreviouslyOwned])));
        self::assertEquals($shelf, $store->shelf('ada'));

        $shelf = $store->save($shelf->withWishBefore('go', 'azul')->withoutWish('chess')->withoutCopy('box-1')->withNote(new Note('azul', 3)));
        self::assertEquals($shelf, $store->shelf('ada'));
        self::assertSame(['go', 'azul', 'old'], array_map(static fn (Wish $wish): string => $wish->game, $store->shelf('ada')->wishes()));

        $empty = $store->save(new Shelf('ada', version: 3));
        self::assertEquals([$empty, 4], [$store->shelf('ada'), $empty->version]);
    }

    public function testTheMembersAreToldApartByCase(): void
    {
        $store = $this->store();
        $store->save(new Shelf('Alix', [new Copy('box', 'azul')]));
        $store->save(new Shelf('alix', [new Copy('box', 'chess'), new Copy('BOX', 'Chess')]));

        self::assertSame(['azul'], array_map(static fn (Copy $copy): string => $copy->game, $store->shelf('Alix')->copies()));
        self::assertSame(['chess', 'Chess'], array_map(static fn (Copy $copy): string => $copy->game, $store->shelf('alix')->copies()));
    }

    public function testAWriterThatReadAnotherVersionWritesNothing(): void
    {
        $store = $this->store();
        $kept = $store->save(self::full());
        $store->save($kept->withoutWish('go'));

        foreach ([0, 1, 3] as $version) {
            self::assertConflict(static fn (): Shelf => $store->save(new Shelf('ada', version: $version)));
        }

        self::assertConflict(static fn (): Shelf => $store->save(new Shelf('bob', version: 1)));
        self::assertCount(3, $store->shelf('ada')->copies());
        self::assertSame([2, 0], [$store->shelf('ada')->version, $store->shelf('bob')->version]);
    }

    /**
     * A shelf with each value a part can hold, and none.
     */
    protected static function full(): Shelf
    {
        return new Shelf(
            'ada',
            [
                new Copy('box-1', 'azul', [CopyStatus::Owned, CopyStatus::ForTrade], 'French, 2nd', 'Attic 🎲', false),
                new Copy('box-2', 'chess', [CopyStatus::Preordered]),
                new Copy('box-3', 'azul', [CopyStatus::PreviouslyOwned], imported: true),
            ],
            [
                new Wish('azul', [WishKind::Wishlist], WishLevel::DontBuy),
                new Wish('chess', [WishKind::WantToBuy, WishKind::WantInTrade], WishLevel::MustHave),
                new Wish('go', [WishKind::WantToPlay]),
                new Wish('old'),
            ],
            [new Note('azul', 10, "Great\nwith 'four' 🎲", ['family', 'short'], 12), new Note('go', plays: 1)],
            Visibility::Members,
            Visibility::Public,
        );
    }

    /**
     * @param callable(): mixed $change
     */
    protected static function assertConflict(callable $change): void
    {
        $refusal = null;

        try {
            $change();
        } catch (ShelfConflict $shelfConflict) {
            $refusal = $shelfConflict;
        }

        self::assertInstanceOf(ShelfConflict::class, $refusal);
    }
}
