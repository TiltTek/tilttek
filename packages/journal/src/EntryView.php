<?php

declare(strict_types=1);

namespace Tilttek\Journal;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * An entry as one reader sees it: the blocks in that reader's audience whose secret the reader knows, in their order,
 * each mention resolved for that reader. It holds nothing the reader may not see, so that a template given it shows
 * it all.
 */
final readonly class EntryView
{
    /**
     * @param list<BlockView> $blocks
     */
    public function __construct(
        public string $id,
        public string $journal,
        public Genre $genre,
        public string $author,
        public string $title,
        public Audience $audience,
        public EntryState $state,
        public array $blocks,
        public ?string $subject = null,
        public ?DateTimeImmutable $publishedAt = null,
    ) {
    }

    /**
     * The view as plain arrays, for a JSON export; the time of publication in RFC 3339.
     *
     * @return array{id: string, journal: string, genre: string, author: string, title: string, audience: string, state: string, subject: string|null, published_at: string|null, blocks: list<array{id: string, kind: string, audience: string, origin: string, secret: string|null, source: string|null, segments: list<array{kind: string, text: string, page: string|null}>}>}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'journal' => $this->journal,
            'genre' => $this->genre->value,
            'author' => $this->author,
            'title' => $this->title,
            'audience' => $this->audience->value,
            'state' => $this->state->value,
            'subject' => $this->subject,
            'published_at' => $this->publishedAt?->format(DateTimeInterface::RFC3339),
            'blocks' => array_map(static fn (BlockView $block): array => $block->toArray(), $this->blocks),
        ];
    }
}
