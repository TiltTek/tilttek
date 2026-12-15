<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook;

use DateTimeImmutable;

/**
 * An edition of the handbook as one player reads it, the input of the application's page or PDF: only the sections
 * meant for them, in reading order, and the credits their sources ask for.
 */
final readonly class PlayerView
{
    /**
     * @param list<Section> $sections
     */
    public function __construct(
        public string $campaign,
        public int $edition,
        public DateTimeImmutable $publishedAt,
        public string $player,
        public array $sections,
    ) {
    }

    public function section(string $key): ?Section
    {
        foreach ($this->sections as $section) {
            if ($section->key === $key) {
                return $section;
            }
        }

        return null;
    }

    /**
     * The attributions of the sections shown, each once, in the order first met: the credits page of the handbook.
     *
     * @return list<Attribution>
     */
    public function attributions(): array
    {
        $attributions = [];

        foreach ($this->sections as $section) {
            if ($section->attribution instanceof Attribution) {
                $attributions[$section->attribution->source."\n".$section->attribution->licence] ??= $section->attribution;
            }
        }

        return array_values($attributions);
    }
}
