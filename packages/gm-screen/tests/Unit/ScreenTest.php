<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\GmScreen\Exception\InvalidScreen;
use Tilttek\GmScreen\Internal\Identifier;
use Tilttek\GmScreen\Internal\Ordering;
use Tilttek\GmScreen\Internal\Text;
use Tilttek\GmScreen\Panel;
use Tilttek\GmScreen\PanelKind;
use Tilttek\GmScreen\Placement;
use Tilttek\GmScreen\Screen;

#[CoversClass(Screen::class)]
#[CoversClass(Ordering::class)]
#[CoversClass(Identifier::class)]
#[CoversClass(Text::class)]
final class ScreenTest extends TestCase
{
    public function testAScreenHoldsItsValues(): void
    {
        $panels = [Panel::note('a', 'A'), Panel::note('b', 'B')];
        $screen = new Screen('screen-1', 'campaign-1', 'member-1', '  The keep  ', $panels, 3);

        self::assertSame('screen-1', $screen->id);
        self::assertSame('campaign-1', $screen->campaign);
        self::assertSame('member-1', $screen->gameMaster);
        self::assertSame('The keep', $screen->title);
        self::assertSame($panels, $screen->panels);
        self::assertSame($panels, $screen->ordered());
        self::assertSame(3, $screen->version);
        self::assertSame(0, new Screen('s', 'c', 'm', 'T')->version);
        self::assertSame([], new Screen('s', 'c', 'm', 'T')->panels);
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function badIdentifiers(): iterable
    {
        yield 'a screen' => ['1', 'c', 'm', 'The identifier of a screen is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.'];
        yield 'a campaign' => ['s', 'a@b', 'm', 'The identifier of a campaign is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.'];
        yield 'a member' => ['s', 'c', '', 'The identifier of a member is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.'];
        yield 'a long one' => [str_repeat('s', Identifier::MAX_LENGTH + 1), 'c', 'm', 'The identifier of a screen'];
        yield 'a line break' => ["s\n", 'c', 'm', 'The identifier of a screen'];
    }

    #[DataProvider('badIdentifiers')]
    public function testIdentifiersHaveTheirShape(string $id, string $campaign, string $member, string $message): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Screen($id, $campaign, $member, 'T');
    }

    public function testAnIdentifierMayBeAHundredAndTwentyEightCharactersLong(): void
    {
        $id = 'S'.str_repeat('9', Identifier::MAX_LENGTH - 1);

        self::assertSame($id, new Screen($id, 'c', 'm', 'T')->id);
    }

    public function testATitleIsBounded(): void
    {
        self::assertSame(Screen::MAX_TITLE, mb_strlen(new Screen('s', 'c', 'm', str_repeat('é', Screen::MAX_TITLE))->title));

        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The title of a screen is 1 to 120 characters.');

        new Screen('s', 'c', 'm', str_repeat('a', Screen::MAX_TITLE + 1));
    }

    public function testAVersionIsNeverNegative(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The version of a screen is 0 or more.');

        new Screen('s', 'c', 'm', 'T', [], -1);
    }

    public function testAScreenHoldsAtMostSoManyPanels(): void
    {
        $panels = array_map(static fn (int $i): Panel => Panel::note('p'.$i, 'P'), range(1, Screen::MAX_PANELS));
        self::assertCount(Screen::MAX_PANELS, new Screen('s', 'c', 'm', 'T', $panels)->panels);

        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('A screen holds at most 48 panels.');

        new Screen('s', 'c', 'm', 'T', [...$panels, Panel::note('one-more', 'P')]);
    }

    public function testAKeyComesOnce(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The key b comes twice among the panels.');

        new Screen('s', 'c', 'm', 'T', [Panel::note('a', 'A'), Panel::note('b', 'B'), Panel::rules('b', 'B', 'x')]);
    }

    /**
     * @param list<Panel>  $panels
     * @param list<string> $order
     */
    #[DataProvider('placements')]
    public function testPlacementsOrderThePanels(array $panels, array $order): void
    {
        $screen = new Screen('s', 'c', 'm', 'T', $panels);

        self::assertSame($order, array_map(static fn (Panel $panel): string => $panel->key, $screen->ordered()));
        self::assertSame(array_map(static fn (Panel $panel): string => $panel->key, $panels), array_map(static fn (Panel $panel): string => $panel->key, $screen->panels));
    }

    /**
     * @return iterable<string, array{list<Panel>, list<string>}>
     */
    public static function placements(): iterable
    {
        $note = static fn (string $key, ?Placement $placement = null): Panel => Panel::note($key, mb_strtoupper($key), placement: $placement);

        yield 'none' => [[$note('a'), $note('b'), $note('c')], ['a', 'b', 'c']];
        yield 'one before' => [[$note('a'), $note('b'), $note('c', Placement::before('a'))], ['c', 'a', 'b']];
        yield 'one after' => [[$note('a', Placement::after('c')), $note('b'), $note('c')], ['b', 'c', 'a']];
        yield 'two before one, in their order' => [[$note('a'), $note('b', Placement::before('a')), $note('c', Placement::before('a'))], ['b', 'c', 'a']];
        yield 'two after one, in their order' => [[$note('x', Placement::after('a')), $note('a'), $note('y', Placement::after('a')), $note('b')], ['a', 'x', 'y', 'b']];
        yield 'a chain' => [[$note('d', Placement::after('c')), $note('c', Placement::after('b')), $note('b', Placement::after('a')), $note('a')], ['a', 'b', 'c', 'd']];
        yield 'before a placed panel' => [[$note('a'), $note('b', Placement::after('a')), $note('c', Placement::before('b')), $note('d')], ['a', 'c', 'b', 'd']];
        yield 'after a placed panel' => [[$note('a'), $note('b', Placement::before('a')), $note('c', Placement::after('b'))], ['b', 'c', 'a']];
        yield 'both sides' => [[$note('m'), $note('x', Placement::after('m')), $note('y', Placement::before('m')), $note('z')], ['y', 'm', 'x', 'z']];
    }

    public function testAPlacementNamesAPanelOfTheScreen(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The panel a is placed after ghost, which the screen lacks.');

        new Screen('s', 'c', 'm', 'T', [Panel::note('b', 'B'), Panel::note('a', 'A', placement: Placement::after('ghost'))]);
    }

    public function testAPlacementBeforeAMissingPanelIsNamed(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The panel a is placed before ghost, which the screen lacks.');

        new Screen('s', 'c', 'm', 'T', [Panel::note('a', 'A', placement: Placement::before('ghost'))]);
    }

    public function testPlacementsDoNotLoop(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The placements of the panels loop through b.');

        new Screen('s', 'c', 'm', 'T', [
            Panel::note('a', 'A'),
            Panel::note('b', 'B', placement: Placement::after('c')),
            Panel::note('c', 'C', placement: Placement::before('b')),
            Panel::note('d', 'D', placement: Placement::after('b')),
        ]);
    }

    public function testPanelsThatAllPlaceOneAnotherLoop(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The placements of the panels loop through a.');

        new Screen('s', 'c', 'm', 'T', [Panel::note('a', 'A', placement: Placement::after('b')), Panel::note('b', 'B', placement: Placement::after('a'))]);
    }

    public function testAPanelIsFoundByItsKey(): void
    {
        $screen = new Screen('s', 'c', 'm', 'T', [Panel::note('a', 'A'), Panel::note('b', 'B')]);

        self::assertSame('B', $screen->panel('b')?->title);
        self::assertSame('A', $screen->get('a')->title);
        self::assertNull($screen->panel('z'));

        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('No panel of the screen has the key z.');

        $screen->get('z');
    }

    public function testReferencesAreTheEntriesOfOneKindEachOnceInTheOrderShown(): void
    {
        $screen = new Screen('s', 'c', 'm', 'T', [
            Panel::tables('t1', 'T1', ['reaction', 'morale']),
            Panel::conditions('c1', 'C1', ['prone']),
            Panel::tables('t2', 'T2', ['weather', 'reaction'], Placement::before('t1')),
            Panel::conditions('c2', 'C2', ['blinded', 'prone']),
            Panel::note('n', 'N'),
        ]);

        self::assertSame(['weather', 'reaction', 'morale'], $screen->references(PanelKind::Tables));
        self::assertSame(['prone', 'blinded'], $screen->references(PanelKind::Conditions));
        self::assertSame([], $screen->references(PanelKind::Note));
    }

    public function testEachChangeReturnsANewScreenWithTheRestKept(): void
    {
        $screen = new Screen('s', 'c', 'm', 'T', [Panel::note('a', 'A')], 2);

        $titled = $screen->withTitle('Keep');
        self::assertSame(['s', 'c', 'm', 'Keep', 2], [$titled->id, $titled->campaign, $titled->gameMaster, $titled->title, $titled->version]);
        self::assertSame($screen->panels, $titled->panels);
        self::assertSame('T', $screen->title);

        $handed = $screen->withGameMaster('member-2');
        self::assertSame(['s', 'c', 'member-2', 'T', 2], [$handed->id, $handed->campaign, $handed->gameMaster, $handed->title, $handed->version]);
        self::assertSame($screen->panels, $handed->panels);

        $versioned = $screen->withVersion(5);
        self::assertSame(['s', 'c', 'm', 'T', 5], [$versioned->id, $versioned->campaign, $versioned->gameMaster, $versioned->title, $versioned->version]);
        self::assertSame($screen->panels, $versioned->panels);

        $panels = [Panel::note('b', 'B')];
        $replaced = $screen->withPanels($panels);
        self::assertSame(['s', 'c', 'm', 'T', 2], [$replaced->id, $replaced->campaign, $replaced->gameMaster, $replaced->title, $replaced->version]);
        self::assertSame($panels, $replaced->panels);
    }

    public function testAPanelIsPutInPlaceOrAfterTheOthers(): void
    {
        $screen = new Screen('s', 'c', 'm', 'T', [Panel::note('a', 'A'), Panel::note('b', 'B')]);

        self::assertSame(['a', 'b', 'c'], array_map(static fn (Panel $panel): string => $panel->key, $screen->withPanel(Panel::note('c', 'C'))->panels));

        $changed = $screen->withPanel(Panel::rules('a', 'Rules', 'text'));
        self::assertSame(['a', 'b'], array_map(static fn (Panel $panel): string => $panel->key, $changed->panels));
        self::assertSame('Rules', $changed->panels[0]->title);
    }

    public function testAPanelIsRemoved(): void
    {
        $screen = new Screen('s', 'c', 'm', 'T', [Panel::note('a', 'A'), Panel::note('b', 'B'), Panel::note('c', 'C')]);

        self::assertSame(['a', 'c'], array_map(static fn (Panel $panel): string => $panel->key, $screen->withoutPanel('b')->panels));
    }

    public function testARemovedPanelIsOneOfTheScreen(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('No panel of the screen has the key z.');

        new Screen('s', 'c', 'm', 'T', [Panel::note('a', 'A')])->withoutPanel('z');
    }

    public function testAPanelOthersArePlacedNextToStays(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The panel b is placed after a, which the screen lacks.');

        new Screen('s', 'c', 'm', 'T', [Panel::note('a', 'A'), Panel::note('b', 'B', placement: Placement::after('a'))])->withoutPanel('a');
    }
}
