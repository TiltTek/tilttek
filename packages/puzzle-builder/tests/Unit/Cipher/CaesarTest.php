<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Tests\Unit\Cipher;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\PuzzleBuilder\Cipher\Alphabet;
use Tilttek\PuzzleBuilder\Cipher\Caesar;
use Tilttek\PuzzleBuilder\Exception\InvalidCipher;

#[CoversClass(Caesar::class)]
#[CoversClass(Alphabet::class)]
#[CoversClass(InvalidCipher::class)]
final class CaesarTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function shifts(): iterable
    {
        yield 'a shift' => ['Attack at dawn!', '3', 'Dwwdfn dw gdzq!'];
        yield 'a letter' => ['Attack at dawn!', 'D', 'Dwwdfn dw gdzq!'];
        yield 'a small letter' => ['Attack at dawn!', 'd', 'Dwwdfn dw gdzq!'];
        yield 'the end of the alphabet' => ['xyz XYZ', '3', 'abc ABC'];
        yield 'backwards' => ['abc', '-3', 'xyz'];
        yield 'the longest shift' => ['abc', '25', 'zab'];
        yield 'the longest shift back' => ['abc', '-25', 'bcd'];
        yield 'no shift' => ['abc', '0', 'abc'];
        yield 'two digits' => ['abc', '01', 'bcd'];
        yield 'a shift in the teens' => ['abc', '-19', 'hij'];
        yield 'accents dropped' => ['Élève à l’œil', '1', 'Fmfwf b m’œjm'];
        yield 'digits and signs kept' => ['Room 12, 3rd floor.', '13', 'Ebbz 12, 3eq sybbe.'];
    }

    #[DataProvider('shifts')]
    public function testEachLetterMovesByTheShift(string $plain, string $key, string $enciphered): void
    {
        $caesar = new Caesar();

        self::assertSame('caesar', $caesar->name());
        self::assertSame($enciphered, $caesar->encipher($plain, $key));
    }

    public function testDecipheringGivesTheTextBackWithoutItsAccents(): void
    {
        $caesar = new Caesar();

        self::assertSame('Attack at dawn!', $caesar->decipher('Dwwdfn dw gdzq!', '3'));
        self::assertSame('Attack at dawn!', $caesar->decipher('Dwwdfn dw gdzq!', 'D'));
        self::assertSame('Eleve', $caesar->decipher($caesar->encipher('Élève', '-7'), '-7'));
        self::assertSame('', $caesar->encipher('', '3'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refusedKeys(): iterable
    {
        yield 'empty' => [''];
        yield 'past 25' => ['26'];
        yield 'past -25' => ['-26'];
        yield 'three digits' => ['003'];
        yield 'a plus sign' => ['+3'];
        yield 'two letters' => ['DE'];
        yield 'a digit and a letter' => ['3a'];
        yield 'a letter and a digit' => ['a3'];
        yield 'a minus sign alone' => ['-'];
        yield 'a newline after' => ["3\n"];
        yield 'an accented letter' => ['É'];
    }

    #[DataProvider('refusedKeys')]
    public function testAKeyOutOfItsShapeIsRefused(string $key): void
    {
        $this->expectException(InvalidCipher::class);
        $this->expectExceptionMessageIsOrContains('A Caesar key is a shift from -25 to 25, or one letter.');

        new Caesar()->encipher('abc', $key);
    }

    public function testATextThatIsNotUtf8IsRefused(): void
    {
        $this->expectException(InvalidCipher::class);
        $this->expectExceptionMessageIsOrContains('A cipher reads UTF-8 text.');

        new Caesar()->encipher("\xFF", '3');
    }

    public function testATextOfTheLongestLengthIsRead(): void
    {
        self::assertSame(str_repeat('b', Alphabet::MAX_TEXT), new Caesar()->encipher(str_repeat('é', Alphabet::MAX_TEXT), '-3'));
    }

    public function testALongerTextIsRefused(): void
    {
        $this->expectException(InvalidCipher::class);
        $this->expectExceptionMessageIsOrContains('A cipher reads 20000 characters at most.');

        new Caesar()->decipher(str_repeat('é', Alphabet::MAX_TEXT + 1), '3');
    }
}
