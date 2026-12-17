<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Tests\Unit\Cipher;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\PuzzleBuilder\Cipher\Alphabet;
use Tilttek\PuzzleBuilder\Cipher\Vigenere;
use Tilttek\PuzzleBuilder\Exception\InvalidCipher;

#[CoversClass(Vigenere::class)]
#[CoversClass(Alphabet::class)]
#[CoversClass(InvalidCipher::class)]
final class VigenereTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function keywords(): iterable
    {
        yield 'the textbook example' => ['ATTACKATDAWN', 'LEMON', 'LXFOPVEFRNHR'];
        yield 'the keyword moves on at letters only' => ['Attack at dawn!', 'LEMON', 'Lxfopv ef rnhr!'];
        yield 'a keyword in small letters' => ['Attack at dawn!', 'lemon', 'Lxfopv ef rnhr!'];
        yield 'a keyword with accents' => ['Attack at dawn!', 'Lémon', 'Lxfopv ef rnhr!'];
        yield 'one letter is a Caesar shift' => ['abc', 'D', 'def'];
        yield 'accents of the text dropped' => ['Été', 'B', 'Fuf'];
    }

    #[DataProvider('keywords')]
    public function testEachLetterMovesByTheNextLetterOfTheKeyword(string $plain, string $key, string $enciphered): void
    {
        $vigenere = new Vigenere();

        self::assertSame('vigenere', $vigenere->name());
        self::assertSame($enciphered, $vigenere->encipher($plain, $key));
    }

    public function testDecipheringGivesTheTextBack(): void
    {
        $vigenere = new Vigenere();

        self::assertSame('Attack at dawn!', $vigenere->decipher('Lxfopv ef rnhr!', 'LEMON'));
        self::assertSame('Le chene', $vigenere->decipher($vigenere->encipher('Le chêne', 'TILTTEK'), 'TILTTEK'));
    }

    public function testAKeywordOfTheLongestLengthIsRead(): void
    {
        self::assertSame('bbb', new Vigenere()->encipher('aaa', str_repeat('B', Alphabet::MAX_KEY)));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function refusedKeys(): iterable
    {
        yield 'empty' => ['', 'A Vigenère key holds 1 letter at least.'];
        yield 'a space' => ['LE MON', 'A key holds the letters A to Z only, accents allowed.'];
        yield 'a digit' => ['LEM0N', 'A key holds the letters A to Z only, accents allowed.'];
        yield 'too long' => [str_repeat('B', Alphabet::MAX_KEY + 1), 'A cipher reads 100 characters at most.'];
        yield 'not UTF-8' => ["\xFF", 'A cipher reads UTF-8 text.'];
    }

    #[DataProvider('refusedKeys')]
    public function testAKeyOutOfItsShapeIsRefused(string $key, string $message): void
    {
        $this->expectException(InvalidCipher::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Vigenere()->decipher('abc', $key);
    }
}
