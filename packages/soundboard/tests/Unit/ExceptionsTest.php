<?php

declare(strict_types=1);

namespace Tilttek\Soundboard\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\Soundboard\Exception\InvalidSound;
use Tilttek\Soundboard\Exception\PlayRefused;
use Tilttek\Soundboard\Exception\SoundboardExceptionInterface;

#[CoversClass(InvalidSound::class)]
#[CoversClass(PlayRefused::class)]
final class ExceptionsTest extends TestCase
{
    public function testEveryExceptionIsCaughtByTheInterfaceOfTheLibrary(): void
    {
        self::assertInstanceOf(SoundboardExceptionInterface::class, InvalidSound::because('x'));
        self::assertInstanceOf(InvalidArgumentException::class, InvalidSound::because('x'));
        self::assertInstanceOf(SoundboardExceptionInterface::class, PlayRefused::for('p', 'k'));
        self::assertInstanceOf(RuntimeException::class, PlayRefused::for('p', 'k'));
    }

    public function testAQuotedTextIsCutTo40Bytes(): void
    {
        self::assertSame('"'.str_repeat('a', 40).'"', InvalidSound::quote(str_repeat('a', 40)));
        self::assertSame('"'.str_repeat('a', 40).'…"', InvalidSound::quote(str_repeat('a', 41)));
        self::assertSame('"b'.str_repeat('a', 39).'…"', InvalidSound::quote('b'.str_repeat('a', 40)));
        self::assertSame('"a/b"', InvalidSound::quote('a/b'));
        self::assertSame('"é"', InvalidSound::quote('é'));
    }
}
