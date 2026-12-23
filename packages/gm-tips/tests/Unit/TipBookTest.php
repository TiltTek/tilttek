<?php

declare(strict_types=1);

namespace Tilttek\GmTips\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\GmTips\Exception\UnknownTip;
use Tilttek\GmTips\Tip;
use Tilttek\GmTips\TipBook;

#[CoversClass(TipBook::class)]
#[CoversClass(UnknownTip::class)]
final class TipBookTest extends TestCase
{
    public function testABookKeepsItsTipsInTheOrderFirstAdded(): void
    {
        $first = $this->tip('first', 'b');
        $second = $this->tip('second', 'a');
        $book = TipBook::of($first, $second);

        self::assertSame([$first, $second], $book->all());
        self::assertCount(2, $book);
        self::assertSame($second, $book->get('second'));
        self::assertTrue($book->has('first'));
        self::assertFalse($book->has('third'));
        self::assertSame([], TipBook::empty()->all());
        self::assertCount(0, TipBook::empty());
    }

    public function testATipWithTheSameIdentifierReplacesTheOldOneAtItsPlace(): void
    {
        $rewritten = $this->tip('first', 'c');
        $book = TipBook::of($this->tip('first', 'a'), $this->tip('second', 'b'));

        self::assertSame([$rewritten, $book->get('second')], $book->with($rewritten)->all());
        self::assertNotSame($rewritten, $book->get('first'));
    }

    public function testAMergeAddsTheTipsOfTheOtherBookAndLetsThemReplace(): void
    {
        $own = $this->tip('first', 'z');
        $added = $this->tip('third', 'c');
        $book = TipBook::of($this->tip('first', 'a'), $this->tip('second', 'b'));

        $merged = $book->merge(TipBook::of($own, $added));

        self::assertSame([$own, $book->get('second'), $added], $merged->all());
        self::assertCount(2, $book);
    }

    public function testABookWithoutSomeTips(): void
    {
        $second = $this->tip('second', 'b');
        $book = TipBook::of($this->tip('first', 'a'), $second, $this->tip('third', 'c'));

        self::assertSame([$second], $book->without('first', 'third', 'unknown')->all());
        self::assertCount(3, $book);
    }

    public function testABookListsEachOfItsTagsOnceSorted(): void
    {
        $book = TipBook::of(new Tip('first', 'First', 'Advice.', ['b', 'a']), new Tip('second', 'Second', 'Advice.', ['c', 'a', '10']));

        self::assertSame(['10', 'a', 'b', 'c'], $book->tags());
    }

    public function testAnUnknownTipIsRefused(): void
    {
        try {
            TipBook::empty()->get('missing');
            self::fail('An unknown tip was given.');
        } catch (UnknownTip $unknownTip) {
            self::assertSame('The book holds no tip "missing".', $unknownTip->getMessage());
        }
    }

    private function tip(string $id, string $tag): Tip
    {
        return new Tip($id, ucfirst($id), 'Advice.', [$tag]);
    }
}
