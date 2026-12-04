<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki;

/**
 * A block as one reader sees it: its pieces, each mention resolved for that reader.
 */
final readonly class BlockView
{
    /**
     * @param list<Segment> $segments its pieces, in their order
     * @param string|null   $secret   the secret that hides it, which its reader knows, or null
     */
    public function __construct(public string $id, public array $segments, public ?string $secret = null)
    {
    }

    /** The text shown, without links. */
    public function plainText(): string
    {
        return implode('', array_map(static fn (Segment $segment): string => $segment->text, $this->segments));
    }

    /**
     * @return array{id: string, secret: string|null, segments: list<array{kind: string, text: string, page: string|null}>}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'secret' => $this->secret,
            'segments' => array_map(static fn (Segment $segment): array => $segment->toArray(), $this->segments),
        ];
    }
}
