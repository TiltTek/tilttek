<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\View;

use Tilttek\HomebrewHub\Homebrew;
use Tilttek\HomebrewHub\Origin;

/**
 * A homebrew as a list shows it, as plain data: what it is, who wrote it, its latest release and licence, how many
 * members endorse it, and the credit of what it remixes.
 */
final readonly class HomebrewCard
{
    /**
     * @param list<string> $tags
     * @param list<Origin> $lineage the original first
     */
    public function __construct(
        public string $id,
        public string $author,
        public string $title,
        public ?string $summary,
        public array $tags,
        public int $latest,
        public string $licence,
        public ?string $system,
        public int $endorsements,
        public bool $retired,
        public array $lineage,
    ) {
    }

    public static function of(Homebrew $homebrew): self
    {
        $latest = $homebrew->latest();

        return new self(
            $homebrew->id,
            $homebrew->author,
            $homebrew->title,
            $homebrew->summary,
            $homebrew->tags,
            $latest->number(),
            $latest->licence->value,
            $latest->system(),
            $homebrew->endorsements(),
            $homebrew->isRetired(),
            $homebrew->lineage,
        );
    }

    /**
     * @return array{id: string, author: string, title: string, summary: ?string, tags: list<string>, latest: int, licence: string, system: ?string, endorsements: int, retired: bool, lineage: list<array{homebrew: string, release: int, author: string, title: string, licence: string}>}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'author' => $this->author,
            'title' => $this->title,
            'summary' => $this->summary,
            'tags' => $this->tags,
            'latest' => $this->latest,
            'licence' => $this->licence,
            'system' => $this->system,
            'endorsements' => $this->endorsements,
            'retired' => $this->retired,
            'lineage' => array_map(static fn (Origin $origin): array => $origin->toArray(), $this->lineage),
        ];
    }
}
