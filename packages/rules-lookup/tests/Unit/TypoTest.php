<?php

declare(strict_types=1);

namespace Tilttek\RulesLookup\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\RulesLookup\Typo;

#[CoversClass(Typo::class)]
final class TypoTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function pairs(): iterable
    {
        yield 'the same word' => ['cover', 'cover', false];
        yield 'a letter left out at the start' => ['over', 'cover', true];
        yield 'a letter left out in the middle' => ['cver', 'cover', true];
        yield 'a letter left out at the end' => ['cove', 'cover', true];
        yield 'a letter left out of four bytes' => ['cver', 'c𝒐ver', true];
        yield 'two letters left out' => ['cer', 'cover', false];
        yield 'a letter left out and another replaced' => ['cvex', 'cover', false];
        yield 'a letter replaced at the start' => ['hover', 'cover', true];
        yield 'a letter replaced in the middle' => ['cozer', 'cover', true];
        yield 'a letter replaced at the end' => ['coven', 'cover', true];
        yield 'two letters replaced' => ['cozen', 'cover', false];
        yield 'both ends replaced' => ['hoven', 'cover', false];
        yield 'two neighbours swapped at the start' => ['ocver', 'cover', true];
        yield 'two neighbours swapped in the middle' => ['cvoer', 'cover', true];
        yield 'two neighbours swapped at the end' => ['covre', 'cover', true];
        yield 'two neighbours swapped and another letter replaced' => ['cvoex', 'cover', false];
        yield 'two letters swapped apart' => ['cevor', 'cover', false];
        yield 'half a swap' => ['cvxer', 'cover', false];
        yield 'the other half of a swap' => ['cxoer', 'cover', false];
        yield 'letters of several bytes swapped' => ['ελληνκιά', 'ελληνικά', true];
        yield 'letters of several bytes replaced' => ['ελληνακά', 'ελληνικά', true];
    }

    #[DataProvider('pairs')]
    public function testOneTypoSeparatesTwoWords(string $one, string $other, bool $separates): void
    {
        self::assertSame($separates, Typo::separates($one, $other));
        self::assertSame($separates, Typo::separates($other, $one));
    }
}
