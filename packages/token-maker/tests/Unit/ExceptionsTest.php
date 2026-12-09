<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker\Tests\Unit;

use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\TokenMaker\Exception\InvalidToken;
use Tilttek\TokenMaker\Exception\TokenMakerExceptionInterface;
use Tilttek\TokenMaker\Exception\UnreadableImage;

#[CoversClass(InvalidToken::class)]
#[CoversClass(UnreadableImage::class)]
final class ExceptionsTest extends TestCase
{
    public function testEveryExceptionIsCaughtByTheInterface(): void
    {
        $previous = new LogicException('cause');
        $unreadable = UnreadableImage::because('Damaged.', $previous);

        self::assertInstanceOf(TokenMakerExceptionInterface::class, $unreadable);
        self::assertInstanceOf(TokenMakerExceptionInterface::class, InvalidToken::because('Refused.'));
        self::assertSame(['Damaged.', 0, $previous], [$unreadable->getMessage(), $unreadable->getCode(), $unreadable->getPrevious()]);
        self::assertNull(UnreadableImage::because('Damaged.')->getPrevious());
        self::assertSame('a.b: refused.', InvalidToken::at('a.b', 'refused.')->getMessage());
        self::assertSame('Refused.', InvalidToken::because('Refused.')->getMessage());
    }
}
