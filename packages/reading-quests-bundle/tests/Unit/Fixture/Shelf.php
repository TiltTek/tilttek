<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture;

use DateTimeImmutable;
use Phil\ReadingProgress\Block;
use Phil\ReadingProgress\Document;
use Phil\ReadingProgress\Position;
use Phil\ReadingProgress\Progress;

/**
 * A document of four blocks of 99 characters: the start of block `b<i>` is at 25 × i percent, the end of `b3` at 100.
 */
final class Shelf
{
    public const string BOOK = 'rulebook';

    public const string READER = 'member:44';

    public static function document(string $id = self::BOOK): Document
    {
        return new Document($id, [
            new Block('b0', str_repeat('a', 99)),
            new Block('b1', str_repeat('b', 99)),
            new Block('b2', str_repeat('c', 99)),
            new Block('b3', str_repeat('d', 99)),
        ]);
    }

    /**
     * The position at the start of block `$block`, or at its end with `$end`.
     */
    public static function at(int $block, bool $end = false): Position
    {
        return self::document()->positionAt('b'.$block, $end ? 99 : 0);
    }

    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-01 10:00:00 UTC');
    }

    /**
     * A progress recorded at block `$block`, finished when it is the end of the last block.
     */
    public static function progressAt(int $block, bool $end = false): Progress
    {
        return Progress::none()->record(self::document(), self::READER, self::at($block, $end), self::now()->modify('-1 hour'))->progress;
    }
}
