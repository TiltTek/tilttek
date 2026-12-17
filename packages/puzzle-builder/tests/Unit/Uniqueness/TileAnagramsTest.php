<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Tests\Unit\Uniqueness;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\PuzzleBuilder\Answer\AnswerNormalizer;
use Tilttek\PuzzleBuilder\Exception\InvalidScenario;
use Tilttek\PuzzleBuilder\Uniqueness\TileAnagrams;

#[CoversClass(TileAnagrams::class)]
final class TileAnagramsTest extends TestCase
{
    private const array CHIEN = ['C', 'H', 'I', 'E', 'N'];

    public function testASecondWordFromTheSameTilesIsFound(): void
    {
        $lexicon = ['chien', 'NICHE', 'Chien', 'chat', 'chiens', 'chine', 'Niche!'];

        self::assertSame(['chien', 'NICHE', 'chine'], new TileAnagrams()->solutions(self::CHIEN, $lexicon));
        self::assertSame(['NICHE', 'chine'], new TileAnagrams()->alternatives(self::CHIEN, 'Chien', $lexicon));
        self::assertSame([], new TileAnagrams()->alternatives(self::CHIEN, 'chien', ['chien', 'CHIEN']));
    }

    public function testATileOfTwoLettersIsLaidWhole(): void
    {
        $tiles = ['QU', 'A', 'I', 'S'];

        self::assertSame(['quais', 'quasi'], new TileAnagrams()->solutions($tiles, ['quais', 'quai', 'suqai', 'uqais', 'quasi']));
        self::assertSame(['aqua', 'quaa', 'aaqu'], new TileAnagrams()->solutions(['A', 'Qu', 'A'], ['aqua', 'quaa', 'aaqu', 'auqa']));
    }

    public function testEachTileIsLaidAsManyTimesAsItIsHandedOut(): void
    {
        // AB twice would spell ABAB: it is handed out once.
        self::assertSame(['abba'], new TileAnagrams()->solutions(['AB', 'BA'], ['abab', 'abba']));
    }

    public function testASpellingThatFailsDoesNotHideAnotherOneWithOtherTiles(): void
    {
        // A then B fails at the second B; AB first, then B and A, spells the word.
        self::assertSame(['abba'], new TileAnagrams()->solutions(['A', 'B', 'AB'], ['abba']));
    }

    public function testTilesOfDigitsAreTiles(): void
    {
        self::assertSame(['12', '21'], new TileAnagrams()->solutions(['1', '2'], ['12', '21', '11']));
        self::assertSame(['1212'], new TileAnagrams()->solutions(['12', '12'], ['1212', '1221']));
    }

    public function testAccentsCountOnlyWhenTheNormalizerKeepsThem(): void
    {
        self::assertSame(['été', 'tee'], new TileAnagrams()->solutions(['E', 'T', 'É'], ['été', 'tee', 'tête']));
        self::assertSame(
            ['été'],
            new TileAnagrams(new AnswerNormalizer(keepAccents: true))->solutions(['É', 'T', 'É'], ['été', 'ete', 'tee']),
        );
    }

    public function testAWordTheNormalizerRefusesIsNotOne(): void
    {
        self::assertSame(['chien'], new TileAnagrams()->solutions(self::CHIEN, ['!!!', "\xFF", str_repeat('a', 201), 'chien']));
    }

    public function testTilesLaidInAnotherOrderAreNotTriedAgain(): void
    {
        // Every order of 24 A and 12 AA under the first 48 letters fails at the C; the search ends at once.
        $tiles = ['BC', ...array_fill(0, 24, 'A'), ...array_fill(0, 12, 'AA')];

        self::assertSame([], new TileAnagrams()->solutions($tiles, [str_repeat('a', 48).'cb']));
        self::assertSame([str_repeat('a', 48).'bc'], new TileAnagrams()->solutions($tiles, [str_repeat('a', 48).'bc']));
    }

    public function testTheLargestHandsAreRead(): void
    {
        self::assertSame([str_repeat('a', 50)], new TileAnagrams()->solutions(array_fill(0, TileAnagrams::MAX_TILES, 'A'), [str_repeat('a', 50)]));
        self::assertSame(['quoiqu'], new TileAnagrams()->solutions(['QUOI', 'QU'], ['quoiqu']));
        self::assertSame(['éééé'], new TileAnagrams(new AnswerNormalizer(keepAccents: true))->solutions(['ÉÉÉÉ'], ['éééé']));
    }

    /**
     * @return iterable<string, array{list<string>, string, iterable<string>, string}>
     */
    public static function refusals(): iterable
    {
        yield 'no tile' => [[], 'chien', [], 'A team is handed 1 to 50 tiles.'];
        yield 'too many tiles' => [array_fill(0, TileAnagrams::MAX_TILES + 1, 'A'), 'chien', [], 'A team is handed 1 to 50 tiles.'];
        yield 'a tile too long' => [['QUOIQ'], 'chien', [], 'A tile holds 4 letters at most.'];
        yield 'an empty tile' => [['!'], 'chien', [], 'A tile is refused: The answer holds nothing once normalized.'];
        yield 'an empty answer' => [self::CHIEN, '?', [], 'The answer is refused: The answer holds nothing once normalized.'];
    }

    /**
     * @param list<string>     $tiles
     * @param iterable<string> $lexicon
     */
    #[DataProvider('refusals')]
    public function testWhatIsOutOfBoundsIsRefused(array $tiles, string $answer, iterable $lexicon, string $message): void
    {
        $this->expectException(InvalidScenario::class);
        $this->expectExceptionMessageIsOrContains($message);

        new TileAnagrams()->alternatives($tiles, $answer, $lexicon);
    }
}
