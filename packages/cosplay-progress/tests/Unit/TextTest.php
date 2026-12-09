<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;
use Tilttek\CosplayProgress\Text;

#[CoversClass(Text::class)]
final class TextTest extends TestCase
{
    public function testAnIdentifierIsOneToSixtyFourCharactersFromALetterOrADigit(): void
    {
        self::assertSame('a', Text::identifier('a', 'An identifier'));
        self::assertSame('9x._-Z', Text::identifier('9x._-Z', 'An identifier'));
        self::assertSame('a'.str_repeat('b', 63), Text::identifier('a'.str_repeat('b', 63), 'An identifier'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badIdentifiers(): iterable
    {
        yield 'empty' => [''];
        yield 'too long' => ['a'.str_repeat('b', 64)];
        yield 'from a dash' => ['-a'];
        yield 'from a dot' => ['.a'];
        yield 'a space' => ['a b'];
        yield 'a line break at the end' => ["a\n"];
        yield 'not ASCII' => ['é'];
    }

    #[DataProvider('badIdentifiers')]
    public function testAnIdentifierOutOfItsShapeIsRefused(string $identifier): void
    {
        $this->expectException(InvalidCosplayProgress::class);

        Text::identifier($identifier, 'An identifier');
    }

    public function testTheRefusalOfAnIdentifierShowsIt(): void
    {
        $this->expectExceptionMessageIsOrContains('A step identifier is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "-a" is not.');

        Text::identifier('-a', 'A step identifier');
    }

    public function testALineCountsCharactersNotBytes(): void
    {
        self::assertSame(str_repeat('é', 5), Text::line(str_repeat('é', 5), 'A line', 5));
        self::assertSame(' a ', Text::line(' a ', 'A line', 5));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badLines(): iterable
    {
        yield 'empty' => [''];
        yield 'blank' => ['   '];
        yield 'too long' => [str_repeat('é', 6)];
        yield 'a line feed' => ["a\nb"];
        yield 'a carriage return' => ["a\rb"];
        yield 'not UTF-8' => ["\xFF"];
    }

    #[DataProvider('badLines')]
    public function testALineOutOfItsShapeIsRefused(string $line): void
    {
        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains('A line is one line of 1 to 5 characters, not blank.');

        Text::line($line, 'A line', 5);
    }

    public function testATextMayHoldSeveralLines(): void
    {
        self::assertSame("a\nb\r\nc", Text::text("a\nb\r\nc", 'A text', 6));
        self::assertSame(str_repeat('é', 6), Text::text(str_repeat('é', 6), 'A text', 6));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badTexts(): iterable
    {
        yield 'empty' => [''];
        yield 'blank' => ["  \n "];
        yield 'too long' => [str_repeat('é', 7)];
        yield 'not UTF-8' => ["\xFF"];
    }

    #[DataProvider('badTexts')]
    public function testATextOutOfItsShapeIsRefused(string $text): void
    {
        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains('A text is a text of 1 to 6 characters, not blank.');

        Text::text($text, 'A text', 6);
    }

    public function testAValueShownIsCutAndReplacedWhenNotUtf8(): void
    {
        self::assertSame('short', Text::shown('short'));
        self::assertSame(str_repeat('a', 79).'…', Text::shown(str_repeat('a', 100)));
        self::assertSame('(not UTF-8)', Text::shown("\xFF"));
    }

    public function testAnInstantIsKeptInUtc(): void
    {
        $instant = new DateTimeImmutable('2027-03-01 09:00', new DateTimeZone('America/Toronto'));
        $utc = Text::utc($instant);

        self::assertSame('UTC', $utc->getTimezone()->getName());
        self::assertSame('2027-03-01T14:00:00+00:00', $utc->format(\DATE_ATOM));
    }
}
