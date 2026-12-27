<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Infrastructure\Http;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;
use Tilttek\GameShelfBundle\Infrastructure\Http\Paging;

#[CoversClass(Paging::class)]
final class PagingTest extends TestCase
{
    /**
     * @return iterable<string, array{string, int<0, max>, int, int, int}>
     */
    public static function pages(): iterable
    {
        yield 'none asked' => ['', 41, 1, 3, 0];
        yield 'the second' => ['2', 41, 2, 3, 20];
        yield 'the last' => ['3', 41, 3, 3, 40];
        yield 'one too far' => ['4', 41, 3, 3, 40];
        yield 'one much too far' => ['99999999999999999999', 41, 3, 3, 40];
        yield 'zero' => ['0', 41, 1, 3, 0];
        yield 'a negative' => ['-1', 41, 1, 3, 0];
        yield 'a text' => ['two', 41, 1, 3, 0];
        yield 'a number and a text' => ['2x', 41, 1, 3, 0];
        yield 'a text and a number' => ['x2', 41, 1, 3, 0];
        yield 'a line after it' => ["2\n", 41, 1, 3, 0];
        yield 'an empty list' => ['2', 0, 1, 1, 0];
        yield 'a full page' => ['2', 20, 1, 1, 0];
    }

    /**
     * @param int<0, max> $count
     */
    #[DataProvider('pages')]
    public function testThePageAskedOrTheNearest(string $asked, int $count, int $page, int $pages, int $offset): void
    {
        $paging = Paging::of(new Request(['page' => $asked]), $count, 20);

        self::assertSame([$page, $pages, $count, 20, $offset], [$paging->page, $paging->pages, $paging->count, $paging->size, $paging->offset()]);
    }

    public function testAListIsABadRequest(): void
    {
        $this->expectException(BadRequestException::class);

        Paging::of(new Request(['page' => ['2']]), 41, 20);
    }
}
