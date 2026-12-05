<?php

declare(strict_types=1);

namespace Tilttek\GmScreen;

use Tilttek\GmScreen\Exception\InvalidScreen;
use Tilttek\GmScreen\Internal\Identifier;
use Tilttek\GmScreen\Internal\Ordering;
use Tilttek\GmScreen\Internal\Text;

/**
 * A game master's screen for one campaign: its title and its panels, kept in the order they were given and shown in
 * the order their placements make. It is checked as a whole: each key once, each placement naming a panel of the
 * screen, no placements that loop. Each change returns a new value.
 */
final readonly class Screen
{
    /** The longest title, in characters. */
    public const int MAX_TITLE = 120;

    /** The most panels one screen holds. */
    public const int MAX_PANELS = 48;

    public string $title;

    /** @var list<Panel> the panels in the order they were given */
    public array $panels;

    /** @var list<Panel> the panels in the order shown */
    private array $order;

    /**
     * @param string      $id         the screen's identifier
     * @param string      $campaign   the identifier of its campaign
     * @param string      $gameMaster the identifier of the member who holds it
     * @param string      $title      one line of 1 to `MAX_TITLE` characters
     * @param list<Panel> $panels     up to `MAX_PANELS`, each key once
     * @param int         $version    0 for a screen not kept yet; the store raises it at each write
     *
     * @throws InvalidScreen when a value is out of its shape or its bounds, a key comes twice, a placement names a panel
     *                       the screen lacks, or placements loop
     */
    public function __construct(
        public string $id,
        public string $campaign,
        public string $gameMaster,
        string $title,
        array $panels = [],
        public int $version = 0,
    ) {
        Identifier::check($id, 'a screen');
        Identifier::check($campaign, 'a campaign');
        Identifier::check($gameMaster, 'a member');
        $this->title = Text::line($title, self::MAX_TITLE, 'title of a screen');

        if ($version < 0) {
            throw InvalidScreen::because('The version of a screen is 0 or more.');
        }

        if (\count($panels) > self::MAX_PANELS) {
            throw InvalidScreen::because(\sprintf('A screen holds at most %d panels.', self::MAX_PANELS));
        }

        $keys = array_map(static fn (Panel $panel): string => $panel->key, $panels);
        $twice = array_values(array_diff_key($keys, array_unique($keys)));

        if ([] !== $twice) {
            throw InvalidScreen::because(\sprintf('The key %s comes twice among the panels.', $twice[0]));
        }

        $this->panels = $panels;
        $this->order = Ordering::order($panels);
    }

    /**
     * The panels in the order shown.
     *
     * @return list<Panel>
     */
    public function ordered(): array
    {
        return $this->order;
    }

    public function panel(string $key): ?Panel
    {
        foreach ($this->panels as $panel) {
            if ($panel->key === $key) {
                return $panel;
            }
        }

        return null;
    }

    /**
     * The tables, or the conditions, the panels of that kind name, each once, in the order shown.
     *
     * @return list<string>
     */
    public function references(PanelKind $kind): array
    {
        $references = [];
        foreach ($this->order as $panel) {
            if ($kind === $panel->kind) {
                foreach ($panel->references as $reference) {
                    $references[$reference] = $reference;
                }
            }
        }

        return array_values($references);
    }

    /**
     * @throws InvalidScreen
     */
    public function withTitle(string $title): self
    {
        return new self($this->id, $this->campaign, $this->gameMaster, $title, $this->panels, $this->version);
    }

    /**
     * @param list<Panel> $panels
     *
     * @throws InvalidScreen
     */
    public function withPanels(array $panels): self
    {
        return new self($this->id, $this->campaign, $this->gameMaster, $this->title, $panels, $this->version);
    }

    /**
     * The screen with this panel in place of the panel of its key, or after the others when none has it.
     *
     * @throws InvalidScreen
     */
    public function withPanel(Panel $panel): self
    {
        $panels = $this->panels;

        foreach ($panels as $index => $kept) {
            if ($kept->key === $panel->key) {
                $panels[$index] = $panel;

                return $this->withPanels($panels);
            }
        }

        $panels[] = $panel;

        return $this->withPanels($panels);
    }

    /**
     * The screen without the panel of the key.
     *
     * @throws InvalidScreen when no panel has the key, or another panel is placed next to it
     */
    public function withoutPanel(string $key): self
    {
        $this->get($key);

        return $this->withPanels(array_values(array_filter($this->panels, static fn (Panel $panel): bool => $panel->key !== $key)));
    }

    /**
     * The panel of the key, or an exception.
     *
     * @throws InvalidScreen when no panel has the key
     */
    public function get(string $key): Panel
    {
        return $this->panel($key) ?? throw InvalidScreen::because(\sprintf('No panel of the screen has the key %s.', $key));
    }

    /**
     * @throws InvalidScreen
     */
    public function withGameMaster(string $gameMaster): self
    {
        return new self($this->id, $this->campaign, $gameMaster, $this->title, $this->panels, $this->version);
    }

    /**
     * @throws InvalidScreen when the version is below 0
     */
    public function withVersion(int $version): self
    {
        return new self($this->id, $this->campaign, $this->gameMaster, $this->title, $this->panels, $version);
    }
}
