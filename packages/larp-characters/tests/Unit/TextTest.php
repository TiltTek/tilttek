<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Text;

#[CoversClass(Text::class)]
final class TextTest extends TestCase
{
    public function testAValueShownIsCutTo80Characters(): void
    {
        self::assertSame(str_repeat('é', 80), Text::shown(str_repeat('é', 80)));
        self::assertSame(str_repeat('k', 79).'…', Text::shown(str_repeat('k', 81)));
        self::assertSame('(not UTF-8)', Text::shown("\xff"));
    }

    public function testAnIdentifierEndsWhereItsTextEnds(): void
    {
        self::assertSame('a.b_c-9', Text::identifier('a.b_c-9', 'An identifier'));

        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('An identifier is 1 to 64 ASCII letters');

        Text::identifier("abc\n", 'An identifier');
    }

    public function testALineHasNoBreak(): void
    {
        self::assertTrue(Text::isLine('a b', 3));
        self::assertFalse(Text::isLine("a\n", 3));
        self::assertTrue(Text::isText("a\n", 3));
        self::assertFalse(Text::isText('abcd', 3));
    }
}
