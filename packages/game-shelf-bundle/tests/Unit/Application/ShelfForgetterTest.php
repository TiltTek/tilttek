<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Application;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\CopyStatus;
use Tilttek\GameShelf\Event\CopyRemoved;
use Tilttek\GameShelf\Event\CopyWithdrawnFromTrade;
use Tilttek\GameShelf\Event\WishWithdrawn;
use Tilttek\GameShelf\Exception\InvalidShelf;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelfBundle\Application\ShelfForgetter;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Database;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Site;

#[CoversClass(ShelfForgetter::class)]
final class ShelfForgetterTest extends TestCase
{
    private Site $site;

    #[Override]
    protected function setUp(): void
    {
        $this->site = new Site(Database::sqlite());
    }

    public function testWhatLeavesTheShelfIsToldOnce(): void
    {
        $this->site->rows->save(new Shelf('ada', [new Copy('box-1', 'azul', [CopyStatus::Owned, CopyStatus::ForTrade]), new Copy('box-2', 'chess')], [new Wish('go')]));

        self::assertTrue($this->site->forgetter->forget('ada'));
        self::assertEquals([
            new CopyWithdrawnFromTrade('ada', 'box-1', 'azul'),
            new CopyRemoved('ada', 'box-1', 'azul'),
            new CopyRemoved('ada', 'box-2', 'chess'),
            new WishWithdrawn('ada', 'go'),
        ], $this->site->listener->events);
        self::assertSame(0, $this->site->rows->shelf('ada')->version);

        self::assertFalse($this->site->forgetter->forget('ada'));
        self::assertCount(4, $this->site->listener->events);
    }

    public function testAShelfChangedMeanwhileGoesWithWhatItHoldsNow(): void
    {
        $this->site->rows->save(new Shelf('ada', [new Copy('box-1', 'azul')]));
        $this->site->store->before = [function (): void {
            $this->site->rows->save($this->site->rows->shelf('ada')->withCopy(new Copy('box-2', 'chess')));
        }];

        self::assertTrue($this->site->forgetter->forget('ada'));
        self::assertSame(['CopyRemoved', 'CopyRemoved'], $this->site->listener->told());
        self::assertSame(0, $this->site->rows->shelf('ada')->version);
    }

    public function testANameThatIsNoIdentifierIsRefused(): void
    {
        $this->expectException(InvalidShelf::class);

        $this->site->forgetter->forget('ada@example.com');
    }
}
