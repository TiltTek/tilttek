<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CampaignWiki\Appearance;
use Tilttek\CampaignWiki\Block;
use Tilttek\CampaignWiki\BlockView;
use Tilttek\CampaignWiki\Exception\InvalidWiki;
use Tilttek\CampaignWiki\Internal\Identifier;
use Tilttek\CampaignWiki\Internal\Text;
use Tilttek\CampaignWiki\Mention;
use Tilttek\CampaignWiki\Page;
use Tilttek\CampaignWiki\PageKind;
use Tilttek\CampaignWiki\PageLink;
use Tilttek\CampaignWiki\PageView;
use Tilttek\CampaignWiki\Segment;
use Tilttek\CampaignWiki\SegmentKind;

#[CoversClass(Block::class)]
#[CoversClass(Page::class)]
#[CoversClass(Appearance::class)]
#[CoversClass(PageLink::class)]
#[CoversClass(Segment::class)]
#[CoversClass(BlockView::class)]
#[CoversClass(PageView::class)]
#[CoversClass(Identifier::class)]
#[CoversClass(Text::class)]
final class ValuesTest extends TestCase
{
    public function testABlockHoldsItsTextItsSecretAndItsMentions(): void
    {
        $block = new Block('b1', 'Ask [[Duke Orlo]] about [[duke orlo|him]] and [[Ash]].', 'duke-ghoul');

        self::assertSame('b1', $block->id);
        self::assertSame('duke-ghoul', $block->secret);
        self::assertSame(['duke orlo', 'ash'], $block->mentionKeys());
        self::assertCount(7, $block->parts());
        self::assertInstanceOf(Mention::class, $block->parts()[1]);
        self::assertNull(new Block('b2', 'Plain.')->secret);
        self::assertSame([], new Block('b2', 'Plain.')->mentionKeys());
    }

    public function testABlockReaches200MentionsAnd20000Characters(): void
    {
        self::assertCount(200, new Block('b', str_repeat('[[A]]', 200))->parts());
        self::assertSame(20_000, mb_strlen(new Block('b', str_repeat('é', 20_000))->text));
        self::assertSame("Line\nnext\r\n\tindented", new Block('b', "Line\nnext\r\n\tindented")->text);
    }

    public function testABlockOf201MentionsIsRefused(): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('A block holds 200 mentions at most.');

        new Block('b', str_repeat('[[A]]', 201));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badTexts(): iterable
    {
        yield 'empty' => [''];
        yield 'too long' => [str_repeat('a', 20_001)];
        yield 'not UTF-8' => ["\xC3\x28"];
        yield 'a null byte' => ["a\x00b"];
        yield 'a bell' => ["a\x07b"];
        yield 'a backspace' => ["a\x08b"];
        yield 'a vertical tab' => ["a\x0Bb"];
        yield 'a form feed' => ["a\x0Cb"];
        yield 'a shift out' => ["a\x0Eb"];
        yield 'an escape' => ["a\x1Bb"];
        yield 'a unit separator' => ["a\x1Fb"];
        yield 'a delete' => ["a\x7Fb"];
    }

    #[DataProvider('badTexts')]
    public function testABlockTextOutOfShapeIsRefused(string $text): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('The text of a block is 1 to 20000 characters of UTF-8');

        new Block('b', $text);
    }

    public function testABlockIdentifierIsChecked(): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a block is 1 to 128 letters');

        new Block('1b', 'Text.');
    }

    public function testABlockSecretIsAnIdentifier(): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a secret is');

        new Block('b', 'Text.', 'a secret');
    }

    public function testBlocksAreEqualByIdentifierTextAndSecret(): void
    {
        $block = new Block('b', 'Text.', 's');

        self::assertTrue($block->equals(new Block('b', 'Text.', 's')));
        self::assertFalse($block->equals(new Block('c', 'Text.', 's')));
        self::assertFalse($block->equals(new Block('b', 'Text!', 's')));
        self::assertFalse($block->equals(new Block('b', 'Text.')));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function identifiers(): iterable
    {
        yield 'one letter' => ['a', true];
        yield 'every allowed character' => ['aZ09_.:-', true];
        yield 'the longest' => ['a'.str_repeat('b', 127), true];
        yield 'too long' => ['a'.str_repeat('b', 128), false];
        yield 'empty' => ['', false];
        yield 'a digit first' => ['1a', false];
        yield 'an at sign' => ['a@b', false];
        yield 'a space' => ['a b', false];
        yield 'a line break after' => ["a\n", false];
        yield 'a star' => ['*', false];
    }

    #[DataProvider('identifiers')]
    public function testIdentifiersHaveOneShape(string $value, bool $valid): void
    {
        if (!$valid) {
            $this->expectException(InvalidWiki::class);
        }

        self::assertSame($value, Identifier::check($value, 'a page'));
    }

    public function testAPageHoldsItsNamesBlocksAndSecret(): void
    {
        $blocks = [new Block('b1', 'Ruled by [[Ash]].'), new Block('b2', 'Feared by [[Bo]] and [[ash]].', 's1')];
        $page = new Page('p1', 'c1', 'Duke Orlo', PageKind::Person, ['The Duke', 'Orlo'], $blocks, 's0', 3);

        self::assertSame(['Duke Orlo', 'The Duke', 'Orlo'], $page->names());
        self::assertSame(['duke orlo', 'the duke', 'orlo'], $page->nameKeys());
        self::assertSame(['ash', 'bo'], $page->mentionKeys());
        self::assertSame($blocks[1], $page->block('b2'));
        self::assertNull($page->block('b3'));
        self::assertSame('s0', $page->secret);
        self::assertSame(3, $page->version);
    }

    public function testAPageDefaultsToAnOpenPageOfOtherKindWithoutBlocks(): void
    {
        $page = new Page('p1', 'c1', 'Duke');

        self::assertSame(PageKind::Other, $page->kind);
        self::assertSame([], $page->aliases);
        self::assertSame([], $page->blocks);
        self::assertSame([], $page->mentionKeys());
        self::assertNull($page->secret);
        self::assertSame(0, $page->version);
    }

    public function testAPageReachesItsBounds(): void
    {
        $aliases = array_map(static fn (int $index): string => 'Alias '.$index, range(1, 16));
        $blocks = array_map(static fn (int $index): Block => new Block('b'.$index, 'Text.'), range(1, 200));
        $page = new Page('p1', 'c1', str_repeat('t', 150), PageKind::Place, $aliases, $blocks);

        self::assertCount(16, $page->aliases);
        self::assertCount(200, $page->blocks);
    }

    public function testAPageOf17AliasesIsRefused(): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('A page holds 16 other names at most.');

        new Page('p1', 'c1', 'Duke', aliases: array_map(static fn (int $index): string => 'Alias '.$index, range(1, 17)));
    }

    public function testAPageOf201BlocksIsRefused(): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('A page holds 200 blocks at most.');

        new Page('p1', 'c1', 'Duke', blocks: array_map(static fn (int $index): Block => new Block('b'.$index, 'Text.'), range(1, 201)));
    }

    public function testAPageNamesNothingTwice(): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('The page p1 holds the name "the duke" twice.');

        new Page('p1', 'c1', 'The Duke', aliases: ['the duke']);
    }

    public function testAnAliasNamesNothingTwice(): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('holds the name "orlo" twice.');

        new Page('p1', 'c1', 'The Duke', aliases: ['Orlo', 'orlo']);
    }

    public function testAPageHoldsEachBlockOnce(): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('The page p1 holds the block b1 twice.');

        new Page('p1', 'c1', 'Duke', blocks: [new Block('b1', 'One.'), new Block('b1', 'Two.')]);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function badNames(): iterable
    {
        yield 'an empty title' => ['', 'The title of a page is 1 to 150 characters'];
        yield 'a title too long' => [str_repeat('t', 151), 'The title of a page is'];
        yield 'a title with a space before' => [' Duke', 'The title of a page is'];
        yield 'a title with a space after' => ['Duke ', 'The title of a page is'];
        yield 'a title with a control character' => ["Du\u{200B}ke", 'The title of a page is'];
    }

    #[DataProvider('badNames')]
    public function testATitleOutOfShapeIsRefused(string $title, string $message): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Page('p1', 'c1', $title);
    }

    public function testAnAliasOutOfShapeIsRefused(): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('Another name of a page is 1 to 150 characters');

        new Page('p1', 'c1', 'Duke', aliases: ['']);
    }

    public function testAPageIdentifierIsChecked(): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a page is');

        new Page('p 1', 'c1', 'Duke');
    }

    public function testAPageCampaignIsChecked(): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a campaign is');

        new Page('p1', 'c 1', 'Duke');
    }

    public function testAPageSecretIsChecked(): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a secret is');

        new Page('p1', 'c1', 'Duke', secret: 's 1');
    }

    public function testANegativeVersionIsRefused(): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('The version of a page is 0 or more.');

        new Page('p1', 'c1', 'Duke', version: -1);
    }

    public function testACopyChangesWhatIsGiven(): void
    {
        $page = new Page('p1', 'c1', 'Duke', PageKind::Person, ['Orlo'], [new Block('b1', 'One.')], 's1', 2);

        $same = $page->with();
        self::assertSame(['p1', 'c1', 'Duke', PageKind::Person, ['Orlo'], 's1', 2], [$same->id, $same->campaign, $same->title, $same->kind, $same->aliases, $same->secret, $same->version]);
        self::assertSame($page->blocks, $same->blocks);

        $changed = $page->with('Count', PageKind::Faction, [], [], 's2', version: 3);
        self::assertSame(['Count', PageKind::Faction, [], [], 's2', 3], [$changed->title, $changed->kind, $changed->aliases, $changed->blocks, $changed->secret, $changed->version]);

        self::assertNull($page->with(withoutSecret: true)->secret);
        self::assertNull($page->with(secret: 's9', withoutSecret: true)->secret);
    }

    public function testAnAppearanceIsAPlaceAndAnOptionalSecret(): void
    {
        $appearance = new Appearance('session', 'session-4', 's1');

        self::assertSame(['session', 'session-4', 's1'], [$appearance->kind, $appearance->reference, $appearance->secret]);
        self::assertNull(new Appearance('session', 'session-4')->secret);
        self::assertTrue($appearance->sameAs(new Appearance('session', 'session-4')));
        self::assertFalse($appearance->sameAs(new Appearance('handout', 'session-4')));
        self::assertFalse($appearance->sameAs(new Appearance('session', 'session-5')));
    }

    /**
     * @return iterable<string, array{string, string, string|null, string}>
     */
    public static function badAppearances(): iterable
    {
        yield 'kind' => ['a kind', 'r', null, 'the kind of an appearance'];
        yield 'reference' => ['session', 'a reference', null, 'the reference of an appearance'];
        yield 'secret' => ['session', 'r', 'a secret', 'a secret'];
    }

    #[DataProvider('badAppearances')]
    public function testAnAppearanceIsMadeOfIdentifiers(string $kind, string $reference, ?string $secret, string $what): void
    {
        $this->expectException(InvalidWiki::class);
        $this->expectExceptionMessageIsOrContains('The identifier of '.$what.' is');

        new Appearance($kind, $reference, $secret);
    }

    public function testALinkTellsAPageWithoutItsBlocks(): void
    {
        $link = PageLink::to(new Page('p1', 'c1', 'Duke', PageKind::Person, blocks: [new Block('b', 'Secret.')]));

        self::assertSame(['p1', 'Duke', PageKind::Person], [$link->id, $link->title, $link->kind]);
    }

    public function testViewsTurnToArrays(): void
    {
        $block = new BlockView('b1', [Segment::text('Ask '), Segment::link('the duke', 'p2'), Segment::text(' or '), Segment::wanted('Bo')], 's1');
        $view = new PageView('p1', 'c1', 'Inn', PageKind::Place, ['Tavern'], [$block], 's0');

        self::assertSame('Ask the duke or Bo', $block->plainText());
        self::assertSame(SegmentKind::Link, $block->segments[1]->kind);
        self::assertSame('p2', $block->segments[1]->page);
        self::assertNull($block->segments[0]->page);
        self::assertSame([
            'id' => 'p1',
            'campaign' => 'c1',
            'title' => 'Inn',
            'kind' => 'place',
            'aliases' => ['Tavern'],
            'secret' => 's0',
            'blocks' => [[
                'id' => 'b1',
                'secret' => 's1',
                'segments' => [
                    ['kind' => 'text', 'text' => 'Ask ', 'page' => null],
                    ['kind' => 'link', 'text' => 'the duke', 'page' => 'p2'],
                    ['kind' => 'text', 'text' => ' or ', 'page' => null],
                    ['kind' => 'wanted', 'text' => 'Bo', 'page' => null],
                ],
            ]],
        ], $view->toArray());
    }
}
