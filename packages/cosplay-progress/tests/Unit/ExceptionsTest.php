<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayProgress\Exception\CosplayProgressExceptionInterface;
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;
use Tilttek\CosplayProgress\Exception\ProgressRefused;
use Tilttek\CosplayProgress\Exception\UnknownItem;

#[CoversClass(InvalidCosplayProgress::class)]
#[CoversClass(ProgressRefused::class)]
#[CoversClass(UnknownItem::class)]
final class ExceptionsTest extends TestCase
{
    public function testEveryExceptionIsOfTheLibrary(): void
    {
        self::assertInstanceOf(CosplayProgressExceptionInterface::class, InvalidCosplayProgress::because('a'));
        self::assertInstanceOf(CosplayProgressExceptionInterface::class, ProgressRefused::because('a'));
        self::assertInstanceOf(CosplayProgressExceptionInterface::class, UnknownItem::step('aloy', 'x'));
        self::assertSame('a', InvalidCosplayProgress::because('a')->getMessage());
        self::assertSame('a', ProgressRefused::because('a')->getMessage());
        self::assertSame('steps[0]: a map.', InvalidCosplayProgress::at('steps[0]', 'a map.')->getMessage());
        self::assertSame('Project "aloy" holds no step "x".', UnknownItem::step('aloy', 'x')->getMessage());
        self::assertSame('The stash of "u-201" holds no material "x".', UnknownItem::material('u-201', 'x')->getMessage());
    }
}
