<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\View;

/**
 * A screen as its game master sees it: its panels in the order shown, each with the references its index lacks.
 */
final readonly class ScreenView
{
    /**
     * @param list<PanelView> $panels in the order shown
     */
    public function __construct(
        public string $screen,
        public string $campaign,
        public string $title,
        public int $version,
        public array $panels,
    ) {
    }

    /**
     * Whether every table and condition the screen names is still in its index.
     */
    public function isComplete(): bool
    {
        return array_all($this->panels, static fn (PanelView $panel): bool => $panel->isComplete());
    }

    /**
     * @return array{screen: string, campaign: string, title: string, version: int, panels: list<array{key: string, kind: string, title: string, body: string, references: list<string>, missing: list<string>}>}
     */
    public function toArray(): array
    {
        return [
            'screen' => $this->screen,
            'campaign' => $this->campaign,
            'title' => $this->title,
            'version' => $this->version,
            'panels' => array_map(static fn (PanelView $panel): array => $panel->toArray(), $this->panels),
        ];
    }
}
