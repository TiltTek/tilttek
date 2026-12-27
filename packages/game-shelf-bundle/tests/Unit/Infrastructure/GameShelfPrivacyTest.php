<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Infrastructure;

use Override;
use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\CopyStatus;
use Tilttek\GameShelf\Exception\InvalidShelf;
use Tilttek\GameShelf\Note;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelf\Visibility;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelf\WishKind;
use Tilttek\GameShelf\WishLevel;
use Tilttek\GameShelfBundle\Domain\Model\NoteRecord;
use Tilttek\GameShelfBundle\Infrastructure\Privacy\GameShelfPrivacy;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\RivalConnection;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Site;

#[CoversClass(GameShelfPrivacy::class)]
final class GameShelfPrivacyTest extends TestCase
{
    private RivalConnection $connection;

    private Site $site;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = RivalConnection::sqlite();
        $this->site = new Site($this->connection);
        $this->site->rows->save(new Shelf(
            'ada',
            [new Copy('box', 'azul', [CopyStatus::Owned, CopyStatus::ForTrade], 'French', 'Attic', false, true)],
            [new Wish('chess', [WishKind::Wishlist, WishKind::WantToBuy], WishLevel::MustHave), new Wish('go')],
            [new Note('azul', 8, 'Great', ['family'], 3)],
            Visibility::Members,
            Visibility::Public,
        ));
        $this->site->rows->showAtNights('ada', true);
        $this->site->rows->save(new Shelf('bob', [new Copy('box', 'chess')]));
    }

    public function testTheExportHoldsAllThatIsKept(): void
    {
        self::assertSame([
            'shelf_shown_to' => 'members',
            'wishlist_shown_to' => 'public',
            'shown_at_game_nights' => true,
            'copies' => [['id' => 'box', 'game' => 'azul', 'statuses' => ['owned', 'for_trade'], 'edition' => 'French', 'location' => 'Attic', 'can_be_brought' => false, 'imported' => true]],
            'wishes' => [['game' => 'chess', 'kinds' => ['wishlist', 'want_to_buy'], 'level' => 1], ['game' => 'go', 'kinds' => ['wishlist'], 'level' => null]],
            'notes' => [['game' => 'azul', 'rating' => 8, 'comment' => 'Great', 'tags' => ['family'], 'plays' => 3]],
        ], $this->privacy()->export(DataSubject::fromString('ada')));
    }

    public function testTheErasureLeavesNothingOfTheMember(): void
    {
        $report = $this->privacy()->erase(DataSubject::fromString('ada'));

        self::assertSame('tilttek_game_shelf', $this->privacy()->module()->value);
        self::assertSame('tilttek_game_shelf', $report->module->value);
        self::assertSame(array_fill_keys(['tilttek_game_shelf_shelf', 'tilttek_game_shelf_copy', 'tilttek_game_shelf_wish', 'tilttek_game_shelf_note'], ErasureEffect::Deleted), $report->effects);
        self::assertSame([], $this->privacy()->export(DataSubject::fromString('ada')));
        self::assertSame(['CopyWithdrawnFromTrade', 'CopyRemoved', 'WishWithdrawn', 'WishWithdrawn'], $this->site->listener->told());
        self::assertCount(1, $this->site->rows->shelf('bob')->copies());

        self::assertEquals($report, $this->privacy()->erase(DataSubject::fromString('ada')));
        self::assertSame([], $this->site->listener->events);
    }

    public function testASubjectThatIsNoMemberHasNothingHere(): void
    {
        $subject = DataSubject::fromString('ada@example.com');

        self::assertSame([], $this->privacy()->export($subject));
        self::assertSame('tilttek_game_shelf', $this->privacy()->erase($subject)->module->value);
        self::assertSame(1, $this->site->rows->shelf('ada')->version);
    }

    /**
     * An erasure is never said to be done when a row could not be read.
     */
    public function testAnErasureThatCannotReadTheShelfFails(): void
    {
        $this->connection->executeStatement('UPDATE '.NoteRecord::TABLE.' SET rating = 99');

        $this->expectException(InvalidShelf::class);
        $this->privacy()->erase(DataSubject::fromString('ada'));
    }

    private function privacy(): GameShelfPrivacy
    {
        return new GameShelfPrivacy($this->site->rows, $this->site->rows, $this->site->forgetter);
    }
}
