<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Tests\Unit;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\GmScreen\Event\PanelAdded;
use Tilttek\GmScreen\Event\PanelChanged;
use Tilttek\GmScreen\Event\PanelMoved;
use Tilttek\GmScreen\Event\PanelRemoved;
use Tilttek\GmScreen\Event\ScreenChanged;
use Tilttek\GmScreen\Event\ScreenCreated;
use Tilttek\GmScreen\Event\ScreenDeleted;
use Tilttek\GmScreen\Event\ScreenHandedOver;
use Tilttek\GmScreen\Exception\InvalidScreen;
use Tilttek\GmScreen\Exception\ScreenConflict;
use Tilttek\GmScreen\Exception\ScreenNotFound;
use Tilttek\GmScreen\Exception\ScreenRefused;
use Tilttek\GmScreen\Exception\UnknownReference;
use Tilttek\GmScreen\GmScreens;
use Tilttek\GmScreen\Panel;
use Tilttek\GmScreen\PanelKind;
use Tilttek\GmScreen\Placement;
use Tilttek\GmScreen\Screen;
use Tilttek\GmScreen\Store\InMemoryScreenStore;
use Tilttek\GmScreen\Tests\Unit\Fixture\Index;
use Tilttek\GmScreen\Tests\Unit\Fixture\Observed;
use Tilttek\GmScreen\View\PanelView;
use Tilttek\GmScreen\View\ScreenView;

#[CoversClass(GmScreens::class)]
#[CoversClass(ScreenNotFound::class)]
#[CoversClass(ScreenRefused::class)]
#[CoversClass(UnknownReference::class)]
#[CoversClass(ScreenCreated::class)]
#[CoversClass(ScreenChanged::class)]
#[CoversClass(PanelAdded::class)]
#[CoversClass(PanelChanged::class)]
#[CoversClass(PanelMoved::class)]
#[CoversClass(PanelRemoved::class)]
#[CoversClass(ScreenHandedOver::class)]
#[CoversClass(ScreenDeleted::class)]
#[CoversClass(ScreenView::class)]
#[CoversClass(PanelView::class)]
final class GmScreensTest extends TestCase
{
    private const string GM = 'member-1';

    private InMemoryScreenStore $store;

    private Index $tables;

    private Index $conditions;

    private Observed $observed;

    private GmScreens $screens;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryScreenStore();
        $this->tables = new Index('reaction', 'morale', 'weather');
        $this->conditions = new Index('prone', 'blinded');
        $this->observed = new Observed();
        $this->screens = new GmScreens($this->store, $this->tables, $this->conditions, $this->observed);
    }

    private function screen(string $id = 'screen-1', string $campaign = 'campaign-1'): Screen
    {
        return new Screen($id, $campaign, self::GM, 'The keep', [
            Panel::rules('cover', 'Cover', 'Half cover: +2.'),
            Panel::tables('combat', 'Combat', ['reaction', 'morale'], Placement::before('cover')),
            Panel::conditions('states', 'States', ['prone']),
        ]);
    }

    private function created(): Screen
    {
        $screen = $this->screens->create($this->screen());
        $this->observed->take();
        $this->tables->asked = [];
        $this->conditions->asked = [];

        return $screen;
    }

    public function testAScreenIsCreatedAndToldOnce(): void
    {
        $kept = $this->screens->create($this->screen());

        self::assertSame(1, $kept->version);
        self::assertEquals([new ScreenCreated('screen-1', 'campaign-1')], $this->observed->take());
        self::assertSame($kept, $this->screens->screen('screen-1'));
        self::assertSame(['reaction', 'morale'], $this->tables->asked);
        self::assertSame(['prone'], $this->conditions->asked);
    }

    public function testAServiceWithoutObserverStillKeeps(): void
    {
        $screens = new GmScreens($this->store, $this->tables, $this->conditions);

        self::assertSame(1, $screens->create($this->screen())->version);
        self::assertSame(2, $screens->addPanel('screen-1', Panel::note('n', 'N'), self::GM)->version);
    }

    public function testANewScreenIsAtVersionZero(): void
    {
        $this->expectException(ScreenRefused::class);
        $this->expectExceptionMessageIsOrContains('A new screen is at version 0.');

        $this->screens->create($this->screen()->withVersion(1));
    }

    public function testANewScreenHasAnIdentifierOfItsOwn(): void
    {
        $this->created();

        try {
            $this->screens->create($this->screen());
            self::fail('A second screen of the identifier was created.');
        } catch (ScreenRefused $screenRefused) {
            self::assertSame('A screen has the identifier screen-1.', $screenRefused->getMessage());
        }

        self::assertSame([], $this->observed->take());
    }

    public function testANewScreenNamesTablesTheIndexHas(): void
    {
        try {
            $this->screens->create($this->screen()->withPanel(Panel::tables('more', 'More', ['weather', 'ghost-table'])));
            self::fail('A screen naming a missing table was created.');
        } catch (UnknownReference $unknownReference) {
            self::assertSame('The panel more names the table ghost-table, which its index lacks.', $unknownReference->getMessage());
            self::assertSame('more', $unknownReference->panel);
            self::assertSame(PanelKind::Tables, $unknownReference->kind);
            self::assertSame('ghost-table', $unknownReference->reference);
        }

        self::assertNull($this->store->screen('screen-1'));
        self::assertSame([], $this->observed->take());
    }

    public function testANewScreenNamesConditionsTheIndexHas(): void
    {
        try {
            $this->screens->create($this->screen()->withPanel(Panel::conditions('more', 'More', ['reaction'])));
            self::fail('A screen naming a missing condition was created.');
        } catch (UnknownReference $unknownReference) {
            self::assertSame('The panel more names the condition reaction, which its index lacks.', $unknownReference->getMessage());
            self::assertSame(PanelKind::Conditions, $unknownReference->kind);
        }
    }

    public function testAScreenIsReadByItsIdentifier(): void
    {
        $this->expectException(ScreenNotFound::class);
        $this->expectExceptionMessageIsOrContains('No screen has the identifier screen-9.');

        $this->screens->screen('screen-9');
    }

    public function testAReadChecksTheIdentifier(): void
    {
        $this->expectException(InvalidScreen::class);

        $this->screens->screen('a@b');
    }

    public function testTheScreensOfACampaignAreReadByIdentifier(): void
    {
        $this->screens->create($this->screen('screen-b'));
        $this->screens->create($this->screen('screen-a'));
        $this->screens->create($this->screen('screen-c', 'campaign-2'));

        self::assertSame(['screen-a', 'screen-b'], array_map(static fn (Screen $screen): string => $screen->id, [...$this->screens->screens('campaign-1')]));
        self::assertSame(['screen-a'], array_map(static fn (Screen $screen): string => $screen->id, [...$this->screens->screens('campaign-1', 1)]));
        self::assertCount(2, [...$this->screens->screens('campaign-1', GmScreens::MAX_READ)]);
    }

    public function testAReadOfScreensIsBounded(): void
    {
        foreach ([0, GmScreens::MAX_READ + 1] as $limit) {
            try {
                $this->screens->screens('campaign-1', $limit);
                self::fail('A read out of its bounds was made.');
            } catch (InvalidScreen $invalid) {
                self::assertSame('A read of screens is of 1 to 1000.', $invalid->getMessage());
            }
        }
    }

    public function testAReadOfScreensChecksTheCampaign(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a campaign');

        $this->screens->screens('a b');
    }

    public function testTheGameMasterSeesTheScreenInTheOrderShown(): void
    {
        $this->created();
        $this->tables->forget('morale');

        $view = $this->screens->view('screen-1', self::GM);

        self::assertSame(['combat', 'cover', 'states'], array_map(static fn (PanelView $panel): string => $panel->panel->key, $view->panels));
        self::assertSame(['morale'], $view->panels[0]->missing);
        self::assertFalse($view->panels[0]->isComplete());
        self::assertTrue($view->panels[1]->isComplete());
        self::assertTrue($view->panels[2]->isComplete());
        self::assertFalse($view->isComplete());
        self::assertSame(['reaction', 'morale'], $this->tables->asked);
        self::assertSame(['prone'], $this->conditions->asked);
        self::assertSame([
            'screen' => 'screen-1',
            'campaign' => 'campaign-1',
            'title' => 'The keep',
            'version' => 1,
            'panels' => [
                ['key' => 'combat', 'kind' => 'tables', 'title' => 'Combat', 'body' => '', 'references' => ['reaction', 'morale'], 'missing' => ['morale']],
                ['key' => 'cover', 'kind' => 'rules', 'title' => 'Cover', 'body' => 'Half cover: +2.', 'references' => [], 'missing' => []],
                ['key' => 'states', 'kind' => 'conditions', 'title' => 'States', 'body' => '', 'references' => ['prone'], 'missing' => []],
            ],
        ], $view->toArray());
    }

    public function testAMissingConditionIsShown(): void
    {
        $this->created();
        $this->conditions->forget('prone');

        $view = $this->screens->view('screen-1', self::GM);

        self::assertSame(['prone'], $view->panels[2]->missing);
        self::assertSame([], $view->panels[0]->missing);
    }

    public function testACompleteScreenSaysSo(): void
    {
        $this->created();

        self::assertTrue($this->screens->view('screen-1', self::GM)->isComplete());
        self::assertTrue(new ScreenView('s', 'c', 'T', 1, [])->isComplete());
    }

    public function testOnlyTheGameMasterSeesTheScreen(): void
    {
        $this->created();

        $this->expectException(ScreenRefused::class);
        $this->expectExceptionMessageIsOrContains('Only the game master of the screen screen-1 changes it and sees it.');

        $this->screens->view('screen-1', 'member-2');
    }

    public function testTheGameMasterChangesTheScreenAsAWhole(): void
    {
        $kept = $this->created();
        $this->tables->forget('morale');

        $changed = $this->screens->change($kept->withTitle('The tower')->withPanel(Panel::tables('combat', 'Combat', ['morale', 'weather'])), self::GM);

        self::assertSame(2, $changed->version);
        self::assertSame('The tower', $changed->title);
        self::assertEquals([new ScreenChanged('screen-1')], $this->observed->take());
        self::assertSame(['weather'], $this->tables->asked);
        self::assertSame([], $this->conditions->asked);
    }

    public function testAChangeChecksTheNewEntriesOnly(): void
    {
        $kept = $this->created();

        try {
            $this->screens->change($kept->withPanel(Panel::conditions('states', 'States', ['prone', 'deafened'])), self::GM);
            self::fail('A change naming a missing condition was kept.');
        } catch (UnknownReference $unknownReference) {
            self::assertSame('deafened', $unknownReference->reference);
        }

        self::assertSame(1, $this->store->screen('screen-1')?->version);
        self::assertSame([], $this->observed->take());
    }

    public function testAnEntryOfAnotherKindIsNew(): void
    {
        $kept = $this->created();

        $this->expectException(UnknownReference::class);
        $this->expectExceptionMessageIsOrContains('The panel more names the condition reaction, which its index lacks.');

        $this->screens->change($kept->withPanel(Panel::conditions('more', 'More', ['reaction'])), self::GM);
    }

    public function testAConditionHeldIsNotATable(): void
    {
        $kept = $this->created();

        $this->expectException(UnknownReference::class);
        $this->expectExceptionMessageIsOrContains('The panel more names the table prone, which its index lacks.');

        $this->screens->change($kept->withPanel(Panel::tables('more', 'More', ['prone'])), self::GM);
    }

    public function testOnlyTheGameMasterChangesTheScreen(): void
    {
        $kept = $this->created();

        $this->expectException(ScreenRefused::class);

        $this->screens->change($kept->withTitle('Mine'), 'member-2');
    }

    public function testAScreenStaysInItsCampaign(): void
    {
        $this->created();

        $this->expectException(ScreenRefused::class);
        $this->expectExceptionMessageIsOrContains('A screen stays in its campaign.');

        $this->screens->change(new Screen('screen-1', 'campaign-2', self::GM, 'T', [], 1), self::GM);
    }

    public function testAScreenChangesHandsByHandOverOnly(): void
    {
        $kept = $this->created();

        $this->expectException(ScreenRefused::class);
        $this->expectExceptionMessageIsOrContains('A screen changes hands by handOver() only.');

        $this->screens->change($kept->withGameMaster('member-2'), self::GM);
    }

    public function testAStaleChangeIsNotKept(): void
    {
        $kept = $this->created();
        $this->screens->change($kept->withTitle('First'), self::GM);
        $this->observed->take();

        try {
            $this->screens->change($kept->withTitle('Second'), self::GM);
            self::fail('A stale change was kept.');
        } catch (ScreenConflict) {
        }

        self::assertSame('First', $this->screens->screen('screen-1')->title);
        self::assertSame([], $this->observed->take());
    }

    public function testAChangeNeedsAKeptScreen(): void
    {
        $this->expectException(ScreenNotFound::class);

        $this->screens->change($this->screen(), self::GM);
    }

    public function testAPanelIsAdded(): void
    {
        $this->created();

        $screen = $this->screens->addPanel('screen-1', Panel::tables('travel', 'Travel', ['weather'], Placement::after('combat')), self::GM);

        self::assertSame(2, $screen->version);
        self::assertSame(['combat', 'travel', 'cover', 'states'], array_map(static fn (Panel $panel): string => $panel->key, $screen->ordered()));
        self::assertEquals([new PanelAdded('screen-1', 'travel')], $this->observed->take());
        self::assertSame(['weather'], $this->tables->asked);
    }

    public function testAnAddedPanelHasAKeyOfItsOwn(): void
    {
        $this->created();

        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('A panel of the screen has the key cover.');

        $this->screens->addPanel('screen-1', Panel::note('cover', 'N'), self::GM);
    }

    public function testAnAddedPanelNamesKnownEntries(): void
    {
        $this->created();

        try {
            $this->screens->addPanel('screen-1', Panel::tables('travel', 'Travel', ['ghost']), self::GM);
            self::fail('A panel naming a missing table was added.');
        } catch (UnknownReference $unknownReference) {
            self::assertSame('ghost', $unknownReference->reference);
        }

        self::assertSame([], $this->observed->take());
    }

    public function testOnlyTheGameMasterAddsAPanel(): void
    {
        $this->created();

        $this->expectException(ScreenRefused::class);

        $this->screens->addPanel('screen-1', Panel::note('n', 'N'), 'member-2');
    }

    public function testAPanelIsChangedInPlaceKeepingItsPlacement(): void
    {
        $this->created();
        $this->tables->forget('morale');

        $screen = $this->screens->changePanel('screen-1', Panel::tables('combat', 'Fight', ['morale', 'weather']), self::GM);

        self::assertSame(2, $screen->version);
        self::assertSame('Fight', $screen->get('combat')->title);
        self::assertTrue(Placement::before('cover')->equals($screen->get('combat')->placement));
        self::assertSame(['combat', 'cover', 'states'], array_map(static fn (Panel $panel): string => $panel->key, $screen->ordered()));
        self::assertSame('cover', $screen->panels[0]->key);
        self::assertEquals([new PanelChanged('screen-1', 'combat')], $this->observed->take());
        self::assertSame(['weather'], $this->tables->asked);
    }

    public function testAPanelChangedToNothingNewIsNotKept(): void
    {
        $kept = $this->created();

        self::assertSame($kept, $this->screens->changePanel('screen-1', Panel::tables('combat', 'Combat', ['reaction', 'morale'], Placement::after('states')), self::GM));
        self::assertSame([], $this->observed->take());
    }

    public function testAChangedPanelIsOneOfTheScreen(): void
    {
        $this->created();

        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('No panel of the screen has the key ghost.');

        $this->screens->changePanel('screen-1', Panel::note('ghost', 'G'), self::GM);
    }

    public function testAChangedPanelNamesKnownEntries(): void
    {
        $this->created();

        try {
            $this->screens->changePanel('screen-1', Panel::conditions('states', 'States', ['prone', 'ghost']), self::GM);
            self::fail('A panel naming a missing condition was kept.');
        } catch (UnknownReference $unknownReference) {
            self::assertSame('ghost', $unknownReference->reference);
        }

        self::assertSame([], $this->observed->take());
    }

    public function testOnlyTheGameMasterChangesAPanel(): void
    {
        $this->created();

        $this->expectException(ScreenRefused::class);

        $this->screens->changePanel('screen-1', Panel::note('cover', 'N'), 'member-2');
    }

    public function testAPanelIsPlacedElsewhere(): void
    {
        $this->created();

        $screen = $this->screens->movePanel('screen-1', 'states', Placement::before('combat'), self::GM);

        self::assertSame(['states', 'combat', 'cover'], array_map(static fn (Panel $panel): string => $panel->key, $screen->ordered()));
        self::assertEquals([new PanelMoved('screen-1', 'states')], $this->observed->take());

        $back = $this->screens->movePanel('screen-1', 'combat', null, self::GM);

        self::assertSame(['cover', 'states', 'combat'], array_map(static fn (Panel $panel): string => $panel->key, $back->ordered()));
        self::assertSame(3, $back->version);
        self::assertEquals([new PanelMoved('screen-1', 'combat')], $this->observed->take());
    }

    public function testAPanelLeftInPlaceIsNotKept(): void
    {
        $kept = $this->created();

        self::assertSame($kept, $this->screens->movePanel('screen-1', 'combat', Placement::before('cover'), self::GM));
        self::assertSame($kept, $this->screens->movePanel('screen-1', 'cover', null, self::GM));
        self::assertSame([], $this->observed->take());
        self::assertSame(2, $this->screens->movePanel('screen-1', 'combat', Placement::after('cover'), self::GM)->version);
        self::assertSame(3, $this->screens->movePanel('screen-1', 'cover', Placement::after('states'), self::GM)->version);
    }

    public function testAMoveThatLoopsIsRefused(): void
    {
        $this->created();

        try {
            $this->screens->movePanel('screen-1', 'cover', Placement::after('combat'), self::GM);
            self::fail('A loop was kept.');
        } catch (InvalidScreen $invalidScreen) {
            self::assertStringStartsWith('The placements of the panels loop', $invalidScreen->getMessage());
        }

        self::assertSame([], $this->observed->take());
    }

    public function testOnlyTheGameMasterMovesAPanel(): void
    {
        $this->created();

        $this->expectException(ScreenRefused::class);

        $this->screens->movePanel('screen-1', 'cover', null, 'member-2');
    }

    public function testAMovedPanelIsOneOfTheScreen(): void
    {
        $this->created();

        $this->expectException(InvalidScreen::class);

        $this->screens->movePanel('screen-1', 'ghost', null, self::GM);
    }

    public function testAPanelIsRemoved(): void
    {
        $this->created();

        $screen = $this->screens->removePanel('screen-1', 'states', self::GM);

        self::assertSame(['combat', 'cover'], array_map(static fn (Panel $panel): string => $panel->key, $screen->ordered()));
        self::assertSame(2, $screen->version);
        self::assertEquals([new PanelRemoved('screen-1', 'states')], $this->observed->take());
    }

    public function testAPanelAnotherIsPlacedNextToIsNotRemoved(): void
    {
        $this->created();

        try {
            $this->screens->removePanel('screen-1', 'cover', self::GM);
            self::fail('A panel another is placed next to was removed.');
        } catch (InvalidScreen $invalidScreen) {
            self::assertSame('The panel combat is placed before cover, which the screen lacks.', $invalidScreen->getMessage());
        }

        self::assertSame([], $this->observed->take());
    }

    public function testOnlyTheGameMasterRemovesAPanel(): void
    {
        $this->created();

        $this->expectException(ScreenRefused::class);

        $this->screens->removePanel('screen-1', 'states', 'member-2');
    }

    public function testAScreenIsHandedOver(): void
    {
        $this->created();

        $screen = $this->screens->handOver('screen-1', 'member-2', self::GM);

        self::assertSame('member-2', $screen->gameMaster);
        self::assertSame(2, $screen->version);
        self::assertEquals([new ScreenHandedOver('screen-1', 'member-2')], $this->observed->take());
        self::assertSame(3, $this->screens->addPanel('screen-1', Panel::note('n', 'N'), 'member-2')->version);
    }

    public function testAScreenHandedToItsGameMasterIsNotKept(): void
    {
        $kept = $this->created();

        self::assertSame($kept, $this->screens->handOver('screen-1', self::GM, self::GM));
        self::assertSame([], $this->observed->take());
    }

    public function testAScreenIsHandedToAMember(): void
    {
        $this->created();

        $this->expectException(InvalidScreen::class);

        $this->screens->handOver('screen-1', 'a@b', self::GM);
    }

    public function testOnlyTheGameMasterHandsTheScreenOver(): void
    {
        $this->created();

        $this->expectException(ScreenRefused::class);

        $this->screens->handOver('screen-1', 'member-2', 'member-2');
    }

    public function testAScreenIsDeleted(): void
    {
        $this->created();

        $this->screens->delete('screen-1', self::GM);

        self::assertNull($this->store->screen('screen-1'));
        self::assertEquals([new ScreenDeleted('screen-1', 'campaign-1')], $this->observed->take());
    }

    public function testOnlyTheGameMasterDeletesTheScreen(): void
    {
        $this->created();

        try {
            $this->screens->delete('screen-1', 'member-2');
            self::fail('Another member deleted the screen.');
        } catch (ScreenRefused) {
        }

        self::assertNotNull($this->store->screen('screen-1'));
        self::assertSame([], $this->observed->take());
    }

    public function testEventsCarryIdentifiersOnly(): void
    {
        $events = [
            new ScreenCreated('s', 'c'),
            new ScreenChanged('s'),
            new PanelAdded('s', 'p'),
            new PanelChanged('s', 'p'),
            new PanelMoved('s', 'p'),
            new PanelRemoved('s', 'p'),
            new ScreenHandedOver('s', 'm'),
            new ScreenDeleted('s', 'c'),
        ];

        foreach ($events as $event) {
            self::assertSame('s', $event->screen);
        }

        self::assertSame('c', $events[0]->campaign);
        self::assertSame('p', $events[2]->panel);
        self::assertSame('p', $events[3]->panel);
        self::assertSame('p', $events[4]->panel);
        self::assertSame('p', $events[5]->panel);
        self::assertSame('m', $events[6]->gameMaster);
        self::assertSame('c', $events[7]->campaign);
    }
}
