<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Infrastructure\Doctrine;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\CopyStatus;
use Tilttek\GameShelf\Exception\InvalidShelf;
use Tilttek\GameShelf\Note;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelf\WishKind;
use Tilttek\GameShelf\WishLevel;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\Rows;

#[CoversClass(Rows::class)]
final class RowsTest extends TestCase
{
    public function testEachPartGoesToItsColumnsAndBack(): void
    {
        $copy = new Copy('box', 'azul', [CopyStatus::Owned, CopyStatus::ForTrade], 'French', 'Attic', false, true);
        self::assertSame(['game' => 'azul', 'owned' => true, 'previously_owned' => false, 'preordered' => false, 'for_trade' => true, 'edition' => 'French', 'location' => 'Attic', 'bringable' => false, 'imported' => true], Rows::ofCopy($copy));
        self::assertEquals($copy, Rows::copy(['copy_id' => 'box'] + Rows::ofCopy($copy)));

        $wish = new Wish('azul', [WishKind::Wishlist, WishKind::WantToPlay], WishLevel::LikeToHave);
        self::assertSame(['wishlist' => true, 'want_to_buy' => false, 'want_in_trade' => false, 'want_to_play' => true, 'level' => 3], Rows::ofWish($wish));
        self::assertEquals($wish, Rows::wish(['game' => 'azul'] + Rows::ofWish($wish)));

        $note = new Note('azul', 8, 'Great', ['family', 'two words'], 3);
        self::assertSame(['rating' => 8, 'comment' => 'Great', 'tags' => 'family;two words', 'plays' => 3], Rows::ofNote($note));
        self::assertEquals($note, Rows::note(['game' => 'azul'] + Rows::ofNote($note)));

        $bare = new Note('azul', plays: 1);
        self::assertSame(['rating' => null, 'comment' => null, 'tags' => null, 'plays' => 1], Rows::ofNote($bare));
        self::assertEquals($bare, Rows::note(['game' => 'azul'] + Rows::ofNote($bare)));
    }

    public function testEachDriverGivesItsOwnTypes(): void
    {
        self::assertSame([12, 12, -3, 123_456_789_012_345_678], array_map(Rows::integer(...), [12, '12', '-3', '123456789012345678']));
        self::assertSame([true, true, true, true, false, false, false, false], array_map(Rows::boolean(...), [true, 1, '1', 't', false, 0, '0', 'f']));
        self::assertSame(['', null], array_map(Rows::nullableText(...), ['', null]));
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function wrong(): iterable
    {
        foreach (['a text' => 'x', 'a text and a number' => 'x1', 'a number and a text' => '1x', 'a number and a line' => "1\n", 'an empty text' => '', 'a number too long' => '1234567890123456789', 'null' => null] as $name => $value) {
            yield 'an integer: '.$name => [static fn (): int => Rows::integer($value), 'A column of the game shelves holds an integer.'];
        }

        foreach ([null, 2, 'true'] as $value) {
            yield 'a boolean: '.get_debug_type($value) => [static fn (): bool => Rows::boolean($value), 'A column of the game shelves holds a boolean.'];
        }

        yield 'a text' => [static fn (): string => Rows::text(1), 'A column of the game shelves holds a text.'];
        yield 'a level' => [static fn (): Wish => Rows::wish(['game' => 'azul', 'level' => 6] + Rows::ofWish(new Wish('azul'))), 'A row of the wishes holds an unknown level.'];
        yield 'a visibility' => [static fn (): mixed => Rows::visibility('everyone'), 'A row of the game shelves holds an unknown visibility.'];
    }

    /**
     * @param Closure(): mixed $read
     */
    #[DataProvider('wrong')]
    public function testAValueNoColumnHoldsIsRefused(Closure $read, string $message): void
    {
        $this->expectException(InvalidShelf::class);
        $this->expectExceptionMessageIsOrContains($message);

        $read();
    }
}
