<?php

declare(strict_types=1);

namespace Tilttek\Journal;

/**
 * A block as one reader sees it: its text cut into segments, each mention resolved for that reader.
 */
final readonly class BlockView
{
    /**
     * @param list<Segment> $segments
     * @param string|null   $secret   the secret that hides the block, which its reader knows, or null
     * @param string|null   $source   what the block was assembled from, or null
     */
    public function __construct(
        public string $id,
        public BlockKind $kind,
        public Audience $audience,
        public BlockOrigin $origin,
        public array $segments,
        public ?string $secret = null,
        public ?string $source = null,
    ) {
    }

    /** The text of the block as its reader sees it: each mention as the text it shows. */
    public function text(): string
    {
        return implode('', array_map(static fn (Segment $segment): string => $segment->text, $this->segments));
    }

    /**
     * @return array{id: string, kind: string, audience: string, origin: string, secret: string|null, source: string|null, segments: list<array{kind: string, text: string, page: string|null}>}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind->value,
            'audience' => $this->audience->value,
            'origin' => $this->origin->value,
            'secret' => $this->secret,
            'source' => $this->source,
            'segments' => array_map(static fn (Segment $segment): array => $segment->toArray(), $this->segments),
        ];
    }
}
