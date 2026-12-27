<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Infrastructure\Http;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\Note;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelf\WishLevel;
use Tilttek\GameShelfBundle\Infrastructure\Http\CopyLine;
use Tilttek\GameShelfBundle\Infrastructure\Http\NoteLine;
use Tilttek\GameShelfBundle\Infrastructure\Http\Paging;
use Tilttek\GameShelfBundle\Infrastructure\Http\ShelfLines;
use Tilttek\GameShelfBundle\Infrastructure\Http\WishLine;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Database;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Games;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Members;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Site;

#[CoversClass(CopyLine::class)]
#[CoversClass(NoteLine::class)]
#[CoversClass(ShelfLines::class)]
#[CoversClass(WishLine::class)]
final class ShelfLinesTest extends TestCase
{
    private Games $index;

    private Members $members;

    private ShelfLines $lines;

    #[Override]
    protected function setUp(): void
    {
        $this->index = new Games();
        $this->members = new Members();
        $translator = new class extends IdentityTranslator implements TranslatorInterface {
            /**
             * @param array<mixed> $parameters
             */
            #[Override]
            public function trans(?string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string
            {
                return $domain.':'.$id;
            }
        };
        $this->lines = new ShelfLines($this->index, new Site(Database::sqlite())->open, $this->members, $translator);
    }

    private function page(int $page, int $count): Paging
    {
        return Paging::of(new Request(['page' => (string) $page]), max(0, $count), 2);
    }

    public function testAPageOfCopiesReadsItsTitlesAtOnce(): void
    {
        $copies = [new Copy('box-1', 'go'), new Copy('box-2', 'azul'), new Copy('box-3', 'old'), new Copy('box-4', 'old'), new Copy('box-5', 'lost')];
        $shown = fn (int $page, bool $own): array => array_map(static fn (CopyLine $line): array => [$line->copy->id, $line->title], $this->lines->copies($copies, $this->page($page, 5), $own));

        self::assertSame([['box-3', 'Old game'], ['box-4', 'Old game']], $shown(2, true));
        self::assertSame([['box-5', 'tilttek_game_shelf:game.unnamed']], $shown(3, true));
        self::assertSame([['old'], ['lost']], $this->index->asked);

        // The others are not told the title of a game the catalogue hides.
        self::assertSame([['box-3', 'tilttek_game_shelf:game.unnamed'], ['box-4', 'tilttek_game_shelf:game.unnamed']], $shown(2, false));
        self::assertSame([['box-1', 'tilttek_game_shelf:game.unnamed'], ['box-2', 'Azul']], $shown(1, false));
        self::assertSame([['old'], ['lost'], ['azul']], $this->index->asked);
    }

    public function testAWishKnowsWhetherItIsTheFirstOrTheLastOfItsLevelAcrossThePages(): void
    {
        $wishes = [new Wish('azul', level: WishLevel::MustHave), new Wish('chess', level: WishLevel::MustHave), new Wish('go', level: WishLevel::MustHave), new Wish('old'), new Wish('lost')];
        $shown = fn (int $page): array => array_map(static fn (WishLine $line): array => [$line->wish->game, $line->title, $line->first, $line->last], $this->lines->wishes($wishes, $this->page($page, 5), true));

        self::assertSame([['azul', 'Azul', true, false], ['chess', 'Chess <b>', false, false]], $shown(1));
        self::assertSame([['go', 'Go', false, true], ['old', 'Old game', true, false]], $shown(2));
        self::assertSame([['lost', 'tilttek_game_shelf:game.unnamed', false, true]], $shown(3));
        self::assertSame('tilttek_game_shelf:game.unnamed', $this->lines->wishes($wishes, $this->page(2, 5), false)[1]->title);
    }

    public function testTheNotesKeepTheTitleOfAHiddenGame(): void
    {
        $notes = [new Note('azul', 8), new Note('go', 7), new Note('old', 6)];

        self::assertSame([[6, 'Old game']], array_map(static fn (NoteLine $line): array => [$line->note->rating, $line->title], $this->lines->notes($notes, $this->page(2, 3))));
    }

    public function testTheTitlesAreAskedOnceEach(): void
    {
        self::assertSame(['azul' => 'Azul', 'go' => 'Go'], $this->lines->titles(['azul', 'azul', 'go'], true));
        self::assertSame([['azul', 'go']], $this->index->asked);
    }

    public function testTheDirectoryKnowsWhoReads(): void
    {
        self::assertSame(['Bob', 'tilttek_game_shelf:member.unnamed'], [$this->lines->name('ada', 'bob'), $this->lines->name(null, 'zoe')]);
        self::assertSame([['ada', ['bob']], [null, ['zoe']]], $this->members->asked);
    }
}
