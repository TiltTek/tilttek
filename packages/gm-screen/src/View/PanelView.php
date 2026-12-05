<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\View;

use Tilttek\GmScreen\Panel;

/**
 * A panel as the screen shows it: the panel, and the tables or conditions it names that its index no longer has.
 */
final readonly class PanelView
{
    /**
     * @param list<string> $missing the references gone from the index, in the order the panel names them
     */
    public function __construct(public Panel $panel, public array $missing = [])
    {
    }

    /**
     * Whether every table or condition the panel names is still in its index.
     */
    public function isComplete(): bool
    {
        return [] === $this->missing;
    }

    /**
     * @return array{key: string, kind: string, title: string, body: string, references: list<string>, missing: list<string>}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->panel->key,
            'kind' => $this->panel->kind->value,
            'title' => $this->panel->title,
            'body' => $this->panel->body,
            'references' => $this->panel->references,
            'missing' => $this->missing,
        ];
    }
}
