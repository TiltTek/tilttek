<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Export;

use Tilttek\CampaignWiki\PageView;
use Tilttek\CampaignWiki\Segment;
use Tilttek\CampaignWiki\SegmentKind;

/**
 * Writes pages as one Markdown document: each page an anchor and a second-level heading, its blocks in their order, each
 * link to a page of the document an internal link. The text of a block is written as it is: the blocks hold the
 * Markdown their authors wrote, and a page's title, its other names and the text of each link are escaped.
 */
final class MarkdownExport
{
    /** The characters a title or a link's text has escaped, so that they read as themselves. */
    private const string SPECIAL = '/([\\\\`*_{}\[\]<>()#+!|~-])/';

    private function __construct()
    {
    }

    /**
     * @param list<PageView> $pages the pages, as their reader sees them, in the order to write them
     */
    public static function document(array $pages): string
    {
        return implode("\n\n", array_map(self::page(...), $pages))."\n";
    }

    /** One page: its anchor, its heading, its other names and its blocks. */
    public static function page(PageView $page): string
    {
        $parts = [\sprintf('<a id="%s"></a>', self::anchor($page->id)), '## '.self::escape($page->title)];

        if ([] !== $page->aliases) {
            $parts[] = '*'.implode(', ', array_map(self::escape(...), $page->aliases)).'*';
        }

        foreach ($page->blocks as $block) {
            $parts[] = implode('', array_map(self::segment(...), $block->segments));
        }

        return implode("\n\n", $parts);
    }

    /** The anchor of a page in the document. */
    public static function anchor(string $page): string
    {
        return 'page-'.$page;
    }

    private static function segment(Segment $segment): string
    {
        return match ($segment->kind) {
            SegmentKind::Link => \sprintf('[%s](#%s)', self::escape($segment->text), self::anchor((string) $segment->page)),
            SegmentKind::Wanted => '*'.self::escape($segment->text).'*',
            SegmentKind::Text => $segment->text,
        };
    }

    private static function escape(string $text): string
    {
        return (string) preg_replace(self::SPECIAL, '\\\\$1', $text);
    }
}
