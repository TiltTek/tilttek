<?php

declare(strict_types=1);

namespace Tilttek\Journal\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Internal\Text;
use Tilttek\Journal\Mention;
use Tilttek\Journal\Mentions;

#[CoversClass(Mentions::class)]
#[CoversClass(Mention::class)]
#[CoversClass(Text::class)]
#[CoversClass(InvalidJournal::class)]
final class MentionsTest extends TestCase
{
    public function testATextIsCutIntoItsPiecesAndMentions(): void
    {
        self::assertEquals(
            ['We met ', new Mention('Duke Orlo', 'the duke', '[[Duke Orlo|the duke]]'), ' at ', new Mention('The Inn', 'The Inn', '[[The Inn]]'), '.'],
            Mentions::split('We met [[Duke Orlo|the duke]] at [[The Inn]].'),
        );
    }

    public function testAMentionAloneIsOnePiece(): void
    {
        self::assertEquals([new Mention('Inn', 'Inn', '[[Inn]]')], Mentions::split('[[Inn]]'));
    }

    public function testNamesAndTextsAreTrimmed(): void
    {
        self::assertEquals([new Mention('Duke', 'him', '[[ Duke | him ]]')], Mentions::split('[[ Duke | him ]]'));
    }

    public function testAnEmptyTextShownGivesTheName(): void
    {
        self::assertEquals([new Mention('Duke', 'Duke', '[[Duke|]]')], Mentions::split('[[Duke|]]'));
        self::assertEquals([new Mention('Duke', 'Duke', '[[Duke| ]]')], Mentions::split('[[Duke| ]]'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function plainTexts(): iterable
    {
        yield 'empty' => [''];
        yield 'no brackets' => ['Just words.'];
        yield 'a blank name' => ['[[ ]] stays'];
        yield 'a line break' => ["[[Du\nke]]"];
        yield 'single brackets' => ['[Duke]'];
        yield 'a control character' => ["[[Du\u{200B}ke]]"];
    }

    #[DataProvider('plainTexts')]
    public function testATextWithoutMentionsStaysText(string $text): void
    {
        self::assertSame('' === $text ? [] : [$text], Mentions::split($text));
        self::assertSame([], Mentions::of($text));
    }

    public function testANameTooLongStaysText(): void
    {
        $name = str_repeat('a', 151);

        self::assertSame(['[['.$name.']]'], Mentions::split('[['.$name.']]'));
        self::assertEquals([new Mention(str_repeat('a', 150), str_repeat('a', 150), '[['.str_repeat('a', 150).']]')], Mentions::split('[['.str_repeat('a', 150).']]'));
    }

    public function testAMentionWhoseNameOrTextShownIsRefusedStaysText(): void
    {
        $long = str_repeat('a', 151);

        self::assertSame(['[[A|'.$long.']]'], Mentions::split('[[A|'.$long.']]'));
        self::assertSame(["[[A|b\x01]]"], Mentions::split("[[A|b\x01]]"));
        self::assertSame(["[[a\x01|B]]"], Mentions::split("[[a\x01|B]]"));
    }

    public function testATextAfterARefusedMentionJoinsThePlainPieces(): void
    {
        self::assertEquals(['a [[ ]] b ', new Mention('C', 'C', '[[C]]')], Mentions::split('a [[ ]] b [[C]]'));
    }

    public function testTheMentionsOfATextAreListedInOrder(): void
    {
        self::assertEquals([new Mention('A', 'A', '[[A]]'), new Mention('B', 'x', '[[B|x]]')], Mentions::of('[[A]] and [[B|x]]'));
    }

    public function testATextThatIsNotUtf8IsRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('A text to read mentions in is UTF-8.');
        Mentions::split("\xFF");
    }

    public function testAMentionOfABlankNameIsRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('The name a mention gives is 1 to 150 characters, without control characters or surrounding spaces.');
        new Mention(' Duke', 'Duke', '[[ Duke]]');
    }

    public function testAMentionOfABlankTextIsRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('The text a mention shows is 1 to 150 characters');
        new Mention('Duke', '', '[[Duke|]]');
    }
}
