<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki;

/**
 * A page as a list shows it — an index, the pages that mention another, a name looked up —: its identifier, its title
 * and what it describes, never its blocks.
 */
final readonly class PageLink
{
    public function __construct(public string $id, public string $title, public PageKind $kind)
    {
    }

    public static function to(Page $page): self
    {
        return new self($page->id, $page->title, $page->kind);
    }
}
