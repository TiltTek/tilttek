<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCheckin\Exception\AwardRefused;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;
use Tilttek\LarpCheckin\Exception\LarpCheckinExceptionInterface;

#[CoversClass(InvalidLarpCheckin::class)]
#[CoversClass(AwardRefused::class)]
final class ExceptionsTest extends TestCase
{
    public function testEveryExceptionIsOfTheLibrary(): void
    {
        self::assertInstanceOf(LarpCheckinExceptionInterface::class, InvalidLarpCheckin::because('a'));
        self::assertInstanceOf(LarpCheckinExceptionInterface::class, AwardRefused::nobodyAttended('game:1'));
        self::assertSame('a', InvalidLarpCheckin::because('a')->getMessage());
        self::assertSame('rules.waiver: true or false.', InvalidLarpCheckin::at('rules.waiver', 'true or false.')->getMessage());
    }
}
