<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\GmScreen\Exception\InvalidScreen;
use Tilttek\GmScreen\Internal\Identifier;
use Tilttek\GmScreen\Internal\Text;
use Tilttek\GmScreen\Panel;
use Tilttek\GmScreen\PanelKind;
use Tilttek\GmScreen\Placement;
use Tilttek\GmScreen\Side;

#[CoversClass(Panel::class)]
#[CoversClass(PanelKind::class)]
#[CoversClass(Placement::class)]
#[CoversClass(Side::class)]
#[CoversClass(InvalidScreen::class)]
#[CoversClass(Identifier::class)]
#[CoversClass(Text::class)]
final class PanelTest extends TestCase
{
    public function testRulesHoldTheirTrimmedTextWithItsLineEndsWrittenAlike(): void
    {
        $panel = Panel::rules('cover', '  Cover  ', "  Half cover: +2.\r\nThree-quarters: +5.\rTotal: no line.\t ", Placement::after('actions'));

        self::assertSame('cover', $panel->key);
        self::assertSame(PanelKind::Rules, $panel->kind);
        self::assertSame('Cover', $panel->title);
        self::assertSame("Half cover: +2.\nThree-quarters: +5.\nTotal: no line.", $panel->body);
        self::assertSame([], $panel->references);
        self::assertTrue(Placement::after('actions')->equals($panel->placement));
    }

    public function testRulesAreNeverEmpty(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The text of a panel is 1 to 20000 characters.');

        Panel::rules('cover', 'Cover', '   ');
    }

    public function testANoteMayBeEmpty(): void
    {
        $panel = Panel::note('notes', 'Notes');

        self::assertSame(PanelKind::Note, $panel->kind);
        self::assertSame('', $panel->body);
        self::assertNull($panel->placement);
        self::assertSame('a', Panel::note('n', 'N', 'a')->body);
    }

    public function testTextsAreBoundedInCharacters(): void
    {
        self::assertSame(Panel::MAX_BODY, mb_strlen(Panel::note('n', str_repeat('é', Panel::MAX_TITLE), str_repeat('é', Panel::MAX_BODY))->body));

        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The text of a panel is 0 to 20000 characters.');

        Panel::note('n', 'N', str_repeat('a', Panel::MAX_BODY + 1));
    }

    public function testATitleIsBounded(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The title of a panel is 1 to 120 characters.');

        Panel::note('n', str_repeat('a', Panel::MAX_TITLE + 1));
    }

    public function testATitleIsNeverEmpty(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The title of a panel is 1 to 120 characters.');

        Panel::note('n', ' ');
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function forbiddenTexts(): iterable
    {
        yield 'a line break in a title' => ["A\nB", 'body', 'The title of a panel holds a control character or a direction override.'];
        yield 'a tabulation in a title' => ["A\tB", 'body', 'The title of a panel holds a control character or a direction override.'];
        yield 'a direction override in a title' => ["A\u{202E}B", 'body', 'The title of a panel holds a control character or a direction override.'];
        yield 'an isolate in a title' => ["A\u{2066}B", 'body', 'The title of a panel holds a control character or a direction override.'];
        yield 'a control character in a text' => ['A', "a\x07b", 'The text of a panel holds a control character or a direction override.'];
        yield 'a direction override in a text' => ['A', "a\u{202A}b", 'The text of a panel holds a control character or a direction override.'];
        yield 'an isolate in a text' => ['A', "a\u{2069}b", 'The text of a panel holds a control character or a direction override.'];
        yield 'a title not in UTF-8' => ["\xFF", 'body', 'The title of a panel is not valid UTF-8.'];
        yield 'a text not in UTF-8' => ['A', "\xFF", 'The text of a panel is not valid UTF-8.'];
    }

    #[DataProvider('forbiddenTexts')]
    public function testTextsRefuseForbiddenCharacters(string $title, string $body, string $message): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains($message);

        Panel::rules('r', $title, $body);
    }

    public function testATextKeepsItsLineBreaksAndTabulations(): void
    {
        self::assertSame("a\n\tb", Panel::rules('r', 'R', "a\n\tb")->body);
    }

    public function testTablesAndConditionsNameTheirEntriesInOrder(): void
    {
        $tables = Panel::tables('combat', 'Combat', ['reaction', '2d6-morale', 'a.b:c_d-e']);
        $conditions = Panel::conditions('states', 'States', ['prone', 'Frightened']);

        self::assertSame(PanelKind::Tables, $tables->kind);
        self::assertSame(['reaction', '2d6-morale', 'a.b:c_d-e'], $tables->references);
        self::assertSame('', $tables->body);
        self::assertSame(PanelKind::Conditions, $conditions->kind);
        self::assertSame(['prone', 'Frightened'], $conditions->references);
        self::assertCount(Panel::MAX_REFERENCES, Panel::tables('t', 'T', array_map(static fn (int $i): string => 't'.$i, range(1, Panel::MAX_REFERENCES)))->references);
    }

    public function testAPanelOfEntriesNamesAtLeastOne(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('A panel of tables or conditions names 1 to 64 of them.');

        Panel::tables('t', 'T', []);
    }

    public function testAPanelOfEntriesNamesAtMostSoMany(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('A panel of tables or conditions names 1 to 64 of them.');

        Panel::conditions('c', 'C', array_map(static fn (int $i): string => 'c'.$i, range(0, Panel::MAX_REFERENCES)));
    }

    public function testAPanelNamesAnEntryOnce(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('A panel names a table or a condition twice.');

        Panel::tables('t', 'T', ['reaction', 'morale', 'reaction']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badReferences(): iterable
    {
        yield 'empty' => [''];
        yield 'a leading dash' => ['-reaction'];
        yield 'an address' => ['a@b'];
        yield 'a space' => ['a b'];
        yield 'a trailing line break' => ["reaction\n"];
        yield 'too long' => [str_repeat('a', Identifier::MAX_LENGTH + 1)];
    }

    #[DataProvider('badReferences')]
    public function testAReferenceHasItsShape(string $reference): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('A reference is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter or a digit.');

        Panel::conditions('c', 'C', ['prone', $reference]);
    }

    public function testAReferenceMayBeAsLongAsAnIdentifier(): void
    {
        $long = '9'.str_repeat('a', Identifier::MAX_LENGTH - 1);

        self::assertSame([$long], Panel::tables('t', 'T', [$long])->references);
    }

    public function testAPanelOfEntriesHoldsNoText(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The panel t shows tables: it holds no text.');

        new Panel('t', PanelKind::Tables, 'T', 'text', ['reaction']);
    }

    public function testAPanelOfTextNamesNoEntry(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The panel n holds a text: it names no table or condition.');

        new Panel('n', PanelKind::Note, 'N', '', ['reaction']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badKeys(): iterable
    {
        yield 'empty' => [''];
        yield 'a leading digit' => ['1panel'];
        yield 'an address' => ['a@b'];
        yield 'a trailing line break' => ["panel\n"];
        yield 'too long' => [str_repeat('a', Identifier::MAX_KEY_LENGTH + 1)];
    }

    #[DataProvider('badKeys')]
    public function testAKeyHasItsShape(string $key): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The key of a panel is 1 to 64 letters, digits, "_", ".", ":" or "-", starting with a letter.');

        Panel::note($key, 'N');
    }

    #[DataProvider('badKeys')]
    public function testAPlacementNamesAKey(string $key): void
    {
        $this->expectException(InvalidScreen::class);

        Placement::before($key);
    }

    public function testAKeyMayBeSixtyFourCharactersLong(): void
    {
        $key = 'A'.str_repeat('z', Identifier::MAX_KEY_LENGTH - 1);

        self::assertSame($key, Panel::note($key, 'N')->key);
        self::assertSame($key, Placement::after($key)->panel);
    }

    public function testAPanelIsNotPlacedNextToItself(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The panel n cannot be placed next to itself.');

        Panel::note('n', 'N', placement: Placement::before('n'));
    }

    public function testAPlacementIsBeforeOrAfterAPanel(): void
    {
        $before = Placement::before('actions');
        $after = Placement::after('actions');

        self::assertSame(Side::Before, $before->side);
        self::assertSame(Side::After, $after->side);
        self::assertSame('actions', $before->panel);
        self::assertTrue($before->equals(new Placement(Side::Before, 'actions')));
        self::assertFalse($before->equals($after));
        self::assertFalse($before->equals(Placement::before('other')));
        self::assertFalse($before->equals(null));
    }

    public function testAPanelIsPlacedElsewhereWithAllElseKept(): void
    {
        $panel = Panel::tables('combat', 'Combat', ['reaction'], Placement::before('cover'));
        $moved = $panel->withPlacement(Placement::after('notes'));

        self::assertTrue(Placement::after('notes')->equals($moved->placement));
        self::assertSame(['combat', PanelKind::Tables, 'Combat', '', ['reaction']], [$moved->key, $moved->kind, $moved->title, $moved->body, $moved->references]);
        self::assertNull($panel->withPlacement(null)->placement);
        self::assertSame('text', Panel::rules('r', 'R', 'text')->withPlacement(null)->body);
    }

    public function testPanelsAreEqualWhenEveryPartIs(): void
    {
        $panel = Panel::tables('combat', 'Combat', ['reaction', 'morale'], Placement::before('cover'));

        self::assertTrue($panel->equals(Panel::tables('combat', 'Combat', ['reaction', 'morale'], Placement::before('cover'))));
        self::assertFalse($panel->equals(Panel::tables('other', 'Combat', ['reaction', 'morale'], Placement::before('cover'))));
        self::assertFalse($panel->equals(Panel::conditions('combat', 'Combat', ['reaction', 'morale'], Placement::before('cover'))));
        self::assertFalse($panel->equals(Panel::tables('combat', 'Fight', ['reaction', 'morale'], Placement::before('cover'))));
        self::assertFalse($panel->equals(Panel::tables('combat', 'Combat', ['morale', 'reaction'], Placement::before('cover'))));
        self::assertFalse($panel->equals(Panel::tables('combat', 'Combat', ['reaction', 'morale'], Placement::after('cover'))));
        self::assertFalse($panel->equals(Panel::tables('combat', 'Combat', ['reaction', 'morale'])));
        self::assertFalse(Panel::note('n', 'N')->equals(Panel::note('n', 'N', placement: Placement::after('x'))));
        self::assertTrue(Panel::note('n', 'N')->equals(Panel::note('n', 'N')));
        self::assertFalse(Panel::note('n', 'N', 'a')->equals(Panel::note('n', 'N', 'b')));
    }

    public function testAKindSaysWhetherItNamesEntries(): void
    {
        self::assertTrue(PanelKind::Tables->references());
        self::assertTrue(PanelKind::Conditions->references());
        self::assertFalse(PanelKind::Rules->references());
        self::assertFalse(PanelKind::Note->references());
    }
}
