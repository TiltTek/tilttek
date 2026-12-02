<?php

declare(strict_types=1);

namespace Tilttek\Journal\Export;

use DateTimeImmutable;
use Tilttek\Journal\BlockKind;
use Tilttek\Journal\BlockView;
use Tilttek\Journal\EntryView;
use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Segment;
use Tilttek\Journal\SegmentKind;

/**
 * Writes entries as one Markdown document: each entry an anchor and a second-level heading, the day it was published,
 * its blocks in their order — a roll, an oracle answer or a prompt as a quotation — and each link to a page of the
 * campaign's world a link to where the application keeps that page. The text of a block is written as it is: the blocks
 * hold the Markdown their authors wrote, and the title and the text of each link are escaped.
 */
final readonly class MarkdownExport
{
    /** The characters a title or a link's text has escaped, so that they read as themselves. */
    private const string SPECIAL = '/([\\\\`*_{}\[\]<>()#+!|~-])/';

    /**
     * @param string $pageLink where a page of the campaign's world is found, its identifier in place of "%s": a file of
     *                         a wiki exported next to the journal, an address of the application
     *
     * @throws InvalidJournal when the link holds no "%s", or another "%"
     */
    public function __construct(private string $pageLink = '%s.md')
    {
        if (1 !== substr_count($pageLink, '%s') || 1 !== substr_count($pageLink, '%')) {
            throw InvalidJournal::because('The link of a page holds "%s" once, and no other "%".');
        }
    }

    /**
     * @param list<EntryView> $entries the entries, as their reader sees them, in the order to write them
     */
    public function document(array $entries): string
    {
        return implode("\n\n", array_map($this->entry(...), $entries))."\n";
    }

    /** One entry: its anchor, its heading, the day it was published and its blocks. */
    public function entry(EntryView $entry): string
    {
        $parts = [\sprintf('<a id="%s"></a>', self::anchor($entry->id)), '## '.$this->escape($entry->title)];

        if ($entry->publishedAt instanceof DateTimeImmutable) {
            $parts[] = '*'.$entry->publishedAt->format('Y-m-d').'*';
        }

        foreach ($entry->blocks as $block) {
            $parts[] = $this->block($block);
        }

        return implode("\n\n", $parts);
    }

    /** The anchor of an entry in the document. */
    public static function anchor(string $entry): string
    {
        return 'entry-'.$entry;
    }

    private function block(BlockView $block): string
    {
        $text = implode('', array_map($this->segment(...), $block->segments));

        return match ($block->kind) {
            BlockKind::Roll, BlockKind::Oracle, BlockKind::Prompt => '> '.str_replace("\n", "\n> ", str_replace("\r\n", "\n", $text)),
            BlockKind::Text, BlockKind::Event => $text,
        };
    }

    private function segment(Segment $segment): string
    {
        return SegmentKind::Link === $segment->kind
            ? \sprintf('[%s](%s)', $this->escape($segment->text), \sprintf($this->pageLink, rawurlencode((string) $segment->page)))
            : $segment->text;
    }

    private function escape(string $text): string
    {
        return (string) preg_replace(self::SPECIAL, '\\\\$1', $text);
    }
}
