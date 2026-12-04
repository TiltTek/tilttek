<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki;

/**
 * A page as one reader sees it: the blocks whose secret the reader knows, in their order, each mention resolved for that
 * reader. It holds nothing the reader may not see, so that a template given it shows it all.
 */
final readonly class PageView
{
    /**
     * @param list<string>    $aliases
     * @param list<BlockView> $blocks
     * @param string|null     $secret  the secret that hides the page, which its reader knows, or null
     */
    public function __construct(
        public string $id,
        public string $campaign,
        public string $title,
        public PageKind $kind,
        public array $aliases,
        public array $blocks,
        public ?string $secret = null,
    ) {
    }

    /**
     * The view as plain arrays, for a JSON export.
     *
     * @return array{id: string, campaign: string, title: string, kind: string, aliases: list<string>, secret: string|null, blocks: list<array{id: string, secret: string|null, segments: list<array{kind: string, text: string, page: string|null}>}>}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'campaign' => $this->campaign,
            'title' => $this->title,
            'kind' => $this->kind->value,
            'aliases' => $this->aliases,
            'secret' => $this->secret,
            'blocks' => array_map(static fn (BlockView $block): array => $block->toArray(), $this->blocks),
        ];
    }
}
