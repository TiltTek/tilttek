<?php

declare(strict_types=1);

namespace Tilttek\GmScreen;

use Tilttek\GmScreen\Contract\ConditionIndex;
use Tilttek\GmScreen\Contract\ScreenObserver;
use Tilttek\GmScreen\Contract\ScreenStore;
use Tilttek\GmScreen\Contract\TableIndex;
use Tilttek\GmScreen\Event\PanelAdded;
use Tilttek\GmScreen\Event\PanelChanged;
use Tilttek\GmScreen\Event\PanelMoved;
use Tilttek\GmScreen\Event\PanelRemoved;
use Tilttek\GmScreen\Event\ScreenChanged;
use Tilttek\GmScreen\Event\ScreenCreated;
use Tilttek\GmScreen\Event\ScreenDeleted;
use Tilttek\GmScreen\Event\ScreenEvent;
use Tilttek\GmScreen\Event\ScreenHandedOver;
use Tilttek\GmScreen\Exception\InvalidScreen;
use Tilttek\GmScreen\Exception\ScreenConflict;
use Tilttek\GmScreen\Exception\ScreenNotFound;
use Tilttek\GmScreen\Exception\ScreenRefused;
use Tilttek\GmScreen\Exception\UnknownReference;
use Tilttek\GmScreen\Internal\Identifier;
use Tilttek\GmScreen\View\PanelView;
use Tilttek\GmScreen\View\ScreenView;

/**
 * The service of the screens: it creates them for a campaign, changes them as a whole or a panel at a time — added,
 * changed in place, placed elsewhere, removed —, hands them over, deletes them, and shows them to their game master. A
 * table or a condition a panel names is checked against its index when the panel first names it. It reads from the
 * store, changes, keeps, then tells the observer what happened, each fact once. It keeps no state between calls.
 *
 * Only a screen's game master changes it, hands it over, deletes it and sees it through this service.
 */
final readonly class GmScreens
{
    /** The most screens one call reads. */
    public const int MAX_READ = 1_000;

    public function __construct(
        private ScreenStore $store,
        private TableIndex $tables,
        private ConditionIndex $conditions,
        private ?ScreenObserver $observer = null,
    ) {
    }

    /**
     * @throws InvalidScreen  when the identifier is not one
     * @throws ScreenNotFound when no screen has it
     */
    public function screen(string $id): Screen
    {
        return $this->store->screen(Identifier::check($id, 'a screen')) ?? throw ScreenNotFound::withId($id);
    }

    /**
     * The screens of a campaign, by identifier.
     *
     * @param int $limit 1 to 1000
     *
     * @return iterable<Screen>
     *
     * @throws InvalidScreen when the identifier is not one, or the limit is out of its bounds
     */
    public function screens(string $campaign, int $limit = self::MAX_READ): iterable
    {
        Identifier::check($campaign, 'a campaign');

        if ($limit < 1 || $limit > self::MAX_READ) {
            throw InvalidScreen::because(\sprintf('A read of screens is of 1 to %d.', self::MAX_READ));
        }

        return $this->store->screensOf($campaign, $limit);
    }

    /**
     * The screen as its game master sees it: its panels in the order shown, each with the tables or conditions its
     * index no longer has.
     *
     * @throws ScreenNotFound when no screen has the identifier
     * @throws ScreenRefused  when the member is not its game master
     */
    public function view(string $id, string $by): ScreenView
    {
        $screen = $this->owned($id, $by);
        $panels = [];

        foreach ($screen->ordered() as $panel) {
            $panels[] = new PanelView($panel, array_values(array_filter($panel->references, fn (string $reference): bool => !$this->known($panel->kind, $reference))));
        }

        return new ScreenView($screen->id, $screen->campaign, $screen->title, $screen->version, $panels);
    }

    /**
     * Creates a new screen, at version 0.
     *
     * @throws ScreenRefused    when the screen is not at version 0, or a screen has its identifier
     * @throws UnknownReference when a panel names a table or a condition its index lacks
     * @throws ScreenConflict   when a screen of its identifier was kept meanwhile
     */
    public function create(Screen $screen): Screen
    {
        if (0 !== $screen->version) {
            throw ScreenRefused::because('A new screen is at version 0.');
        }

        if ($this->store->screen($screen->id) instanceof Screen) {
            throw ScreenRefused::because(\sprintf('A screen has the identifier %s.', $screen->id));
        }

        $this->checkReferences($screen->panels, null);
        $kept = $this->store->save($screen);
        $this->tell(new ScreenCreated($kept->id, $kept->campaign));

        return $kept;
    }

    /**
     * Replaces the title and the panels of a screen with its change, made on the version read, by its game master. The
     * campaign and the game master stay as they were: `handOver()` changes the game master. Only the tables and the
     * conditions the screen did not name before are checked against their index.
     *
     * @throws ScreenNotFound   when no screen has the identifier
     * @throws ScreenRefused    when the member is not its game master, or the change moves it to another campaign or
     *                          another game master
     * @throws UnknownReference when a panel names a new table or condition its index lacks
     * @throws ScreenConflict   when it changed since it was read
     */
    public function change(Screen $screen, string $by): Screen
    {
        $before = $this->owned($screen->id, $by);

        if ($screen->campaign !== $before->campaign) {
            throw ScreenRefused::because('A screen stays in its campaign.');
        }

        if ($screen->gameMaster !== $before->gameMaster) {
            throw ScreenRefused::because('A screen changes hands by handOver() only.');
        }

        $this->checkReferences($screen->panels, $before);

        return $this->keep($screen, new ScreenChanged($screen->id));
    }

    /**
     * Adds a panel to the screen, after the others or where its placement puts it.
     *
     * @throws ScreenNotFound   when no screen has the identifier
     * @throws ScreenRefused    when the member is not its game master
     * @throws InvalidScreen    when a panel has its key, the screen is full, or its placement names a panel the screen
     *                          lacks
     * @throws UnknownReference when it names a table or a condition its index lacks
     * @throws ScreenConflict   when the screen changed meanwhile
     */
    public function addPanel(string $id, Panel $panel, string $by): Screen
    {
        $before = $this->owned($id, $by);

        if ($before->panel($panel->key) instanceof Panel) {
            throw InvalidScreen::because(\sprintf('A panel of the screen has the key %s.', $panel->key));
        }

        $this->checkReferences([$panel], null);

        return $this->keep($before->withPanel($panel), new PanelAdded($before->id, $panel->key));
    }

    /**
     * Changes a panel of the screen in place: its kind, its title, its text or the entries it names. It keeps its
     * placement; `movePanel()` places it elsewhere.
     *
     * @throws ScreenNotFound   when no screen has the identifier
     * @throws ScreenRefused    when the member is not its game master
     * @throws InvalidScreen    when no panel of the screen has its key
     * @throws UnknownReference when it names a new table or condition its index lacks
     * @throws ScreenConflict   when the screen changed meanwhile
     */
    public function changePanel(string $id, Panel $panel, string $by): Screen
    {
        $before = $this->owned($id, $by);
        $kept = $before->get($panel->key);
        $changed = $panel->withPlacement($kept->placement);

        if ($changed->equals($kept)) {
            return $before;
        }

        $this->checkReferences([$changed], $before);

        return $this->keep($before->withPanel($changed), new PanelChanged($before->id, $panel->key));
    }

    /**
     * Places a panel before or after another, or back among the panels without a placement when null.
     *
     * @throws ScreenNotFound when no screen has the identifier
     * @throws ScreenRefused  when the member is not its game master
     * @throws InvalidScreen  when no panel has the key, or the placement names a panel the screen lacks, the panel
     *                        itself, or makes placements loop
     * @throws ScreenConflict when the screen changed meanwhile
     */
    public function movePanel(string $id, string $panel, ?Placement $placement, string $by): Screen
    {
        $before = $this->owned($id, $by);
        $kept = $before->get($panel);

        if ($placement?->equals($kept->placement) ?? !$kept->placement instanceof Placement) {
            return $before;
        }

        return $this->keep($before->withPanel($kept->withPlacement($placement)), new PanelMoved($before->id, $panel));
    }

    /**
     * Removes a panel from the screen.
     *
     * @throws ScreenNotFound when no screen has the identifier
     * @throws ScreenRefused  when the member is not its game master
     * @throws InvalidScreen  when no panel has the key, or another panel is placed next to it: move that one first
     * @throws ScreenConflict when the screen changed meanwhile
     */
    public function removePanel(string $id, string $panel, string $by): Screen
    {
        $before = $this->owned($id, $by);

        return $this->keep($before->withoutPanel($panel), new PanelRemoved($before->id, $panel));
    }

    /**
     * Hands the screen over to another game master, by their identifier.
     *
     * @throws ScreenNotFound when no screen has the identifier
     * @throws ScreenRefused  when the member is not its game master
     * @throws InvalidScreen  when the new game master's identifier is not one
     * @throws ScreenConflict when the screen changed meanwhile
     */
    public function handOver(string $id, string $to, string $by): Screen
    {
        $before = $this->owned($id, $by);

        if ($to === $before->gameMaster) {
            return $before;
        }

        return $this->keep($before->withGameMaster($to), new ScreenHandedOver($before->id, $to));
    }

    /**
     * @throws ScreenNotFound when no screen has the identifier
     * @throws ScreenRefused  when the member is not its game master
     * @throws ScreenConflict when the screen changed meanwhile
     */
    public function delete(string $id, string $by): void
    {
        $before = $this->owned($id, $by);
        $this->store->delete($before);
        $this->tell(new ScreenDeleted($before->id, $before->campaign));
    }

    /**
     * @throws ScreenNotFound
     * @throws ScreenRefused
     */
    private function owned(string $id, string $by): Screen
    {
        $screen = $this->screen($id);

        if ($by !== $screen->gameMaster) {
            throw ScreenRefused::because(\sprintf('Only the game master of the screen %s changes it and sees it.', $screen->id));
        }

        return $screen;
    }

    /**
     * Checks the tables and the conditions the panels name, but those the screen named before.
     *
     * @param list<Panel> $panels
     *
     * @throws UnknownReference
     */
    private function checkReferences(array $panels, ?Screen $before): void
    {
        $held = [
            PanelKind::Tables->value => array_flip($before?->references(PanelKind::Tables) ?? []),
            PanelKind::Conditions->value => array_flip($before?->references(PanelKind::Conditions) ?? []),
        ];

        foreach ($panels as $panel) {
            foreach ($panel->references as $reference) {
                if (!isset($held[$panel->kind->value][$reference]) && !$this->known($panel->kind, $reference)) {
                    throw UnknownReference::in($panel->key, $panel->kind, $reference);
                }
            }
        }
    }

    private function known(PanelKind $kind, string $reference): bool
    {
        return PanelKind::Conditions === $kind ? $this->conditions->has($reference) : $this->tables->has($reference);
    }

    /**
     * @throws ScreenConflict
     */
    private function keep(Screen $screen, ScreenEvent $event): Screen
    {
        $kept = $this->store->save($screen);
        $this->tell($event);

        return $kept;
    }

    private function tell(ScreenEvent $event): void
    {
        $this->observer?->notify($event);
    }
}
