<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CampaignWiki\Exception\InvalidWiki;
use Tilttek\CampaignWiki\Internal\Name;
use Tilttek\CampaignWiki\Internal\Text;
use Tilttek\CampaignWiki\Mention;
use Tilttek\CampaignWiki\Mentions;

#[CoversClass(Mentions::class)]
#[CoversClass(Mention::class)]
#[CoversClass(Name::class)]
#[CoversClass(Text::class)]
final class MentionsTest extends TestCase
{
    public function testATextWithoutMentionsIsOnePlainPiece(): void
    {
        self::assertSame(['The duke rules the city.'], Mentions::split('The duke rules the city.'));
        self::assertSame([], Mentions::split(''));
        self::assertSame([], Mentions::of('No mention here.'));
    }

    public function testAMentionNamesAPageAndShowsItsName(): void
    {
        $parts = Mentions::split('Ask [[Duke Orlo]] tonight.');

        self::assertCount(3, $parts);
        self::assertSame('Ask ', $parts[0]);
        self::assertInstanceOf(Mention::class, $parts[1]);
        self::assertSame('Duke Orlo', $parts[1]->name);
        self::assertSame('Duke Orlo', $parts[1]->label);
        self::assertSame('[[Duke Orlo]]', $parts[1]->source);
        self::assertSame('duke orlo', $parts[1]->key);
        self::assertSame(' tonight.', $parts[2]);
    }

    public function testAMentionShowsAnotherText(): void
    {
        [$mention] = Mentions::of('[[Duke Orlo|the duke]]');

        self::assertSame('Duke Orlo', $mention->name);
        self::assertSame('the duke', $mention->label);
        self::assertSame('[[Duke Orlo|the duke]]', $mention->source);
    }

    public function testSpacesAroundANameOrItsTextAreDropped(): void
    {
        [$mention] = Mentions::of('[[  Duke Orlo | the duke  ]]');

        self::assertSame('Duke Orlo', $mention->name);
        self::assertSame('the duke', $mention->label);
        self::assertSame('[[  Duke Orlo | the duke  ]]', $mention->source);
    }

    public function testAnEmptyTextShownFallsBackToTheName(): void
    {
        self::assertSame('Duke', Mentions::of('[[Duke|]]')[0]->label);
        self::assertSame('Duke', Mentions::of('[[Duke|   ]]')[0]->label);
    }

    public function testMentionsFollowingEachOtherAreSplitWithoutEmptyPieces(): void
    {
        $parts = Mentions::split('[[Ash]][[Bo]]');

        self::assertCount(2, $parts);
        self::assertInstanceOf(Mention::class, $parts[0]);
        self::assertInstanceOf(Mention::class, $parts[1]);
        self::assertSame(['ash', 'bo'], array_map(static fn (Mention $mention): string => $mention->key, Mentions::of('[[Ash]][[Bo]]')));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notMentions(): iterable
    {
        yield 'empty' => ['[[]]'];
        yield 'blank' => ['[[   ]]'];
        yield 'a line break' => ["[[Duke\nOrlo]]"];
        yield 'a return' => ["[[Duke\rOrlo]]"];
        yield 'a tab' => ["[[Duke\tOrlo]]"];
        yield 'a tab in the text shown' => ["[[Duke|the\tduke]]"];
        yield 'a line break in the text shown' => ["[[Duke|the\nduke]]"];
        yield 'a bracket' => ['[[Duke [Orlo]]]'];
        yield 'single brackets' => ['[Duke]'];
        yield 'unclosed' => ['[[Duke'];
        yield 'a name too long' => ['[['.str_repeat('a', 151).']]'];
        yield 'a text shown too long' => ['[[Duke|'.str_repeat('a', 151).']]'];
    }

    #[DataProvider('notMentions')]
    public function testWhatIsNotAMentionStaysText(string $text): void
    {
        self::assertSame([$text], Mentions::split($text));
    }

    public function testANameAndItsTextReach150Characters(): void
    {
        $name = str_repeat('é', 150);
        [$mention] = Mentions::of('[['.$name.'|'.$name.']]');

        self::assertSame($name, $mention->name);
        self::assertSame($name, $mention->label);
    }

    public function testAMentionAfterTextThatIsNotOneIsStillRead(): void
    {
        $parts = Mentions::split('[[ ]] and [[Ash]] end');

        self::assertSame('[[ ]] and ', $parts[0]);
        self::assertInstanceOf(Mention::class, $parts[1]);
        self::assertSame(' end', $parts[2]);
    }

    public function testPlainPiecesBetweenMentionsAreCutAtTheirOwnLength(): void
    {
        $parts = Mentions::split('Ask [[Ash]] then [[Bo]] and go home.');

        self::assertCount(5, $parts);
        self::assertSame('Ask ', $parts[0]);
        self::assertSame(' then ', $parts[2]);
        self::assertSame(' and go home.', $parts[4]);
    }

    public function testTheMentionsOfATextAreAList(): void
    {
        $mentions = Mentions::of('Ask [[Ash]] then [[Bo]] and [[Cy]].');

        self::assertSame([0, 1, 2], array_keys($mentions));
        self::assertSame(['Ash', 'Bo', 'Cy'], array_map(static fn (Mention $mention): string => $mention->name, $mentions));
    }

    public function testATextNotUtf8IsRefused(): void
    {
        $this->expectException(InvalidWiki::class);

        Mentions::split("\xC3\x28");
    }

    public function testNamesThatReadTheSameShareTheirKey(): void
    {
        self::assertSame(Name::key('Café  Noir'), Name::key("cafe\u{301} noir"));
        self::assertSame('strasse', Name::key('STRASSE'));
        self::assertSame('strasse', Name::key('Straße'));
        self::assertSame('fi', Name::key("\u{FB01}"));
        self::assertSame('a b', Name::key("A \u{00A0}\tB"));
        self::assertSame('a b', Name::key("\u{3000}A B\u{00A0}"), 'Spaces around a name are dropped.');
    }

    public function testAMentionIsBuiltOfNames(): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('The name a mention gives is 1 to 150 characters');

        new Mention(' Duke', 'Duke', '[[ Duke]]');
    }

    public function testAMentionShowsAName(): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('The text a mention shows is 1 to 150 characters');

        new Mention('Duke', '', '[[Duke]]');
    }
}
