<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki;

/**
 * A piece of a block as one reader sees it: plain text, a link to a page, or a name no page holds yet.
 */
final readonly class Segment
{
    /**
     * @param string      $text the text shown: the plain text, or the text of the mention
     * @param string|null $page the page a link leads to; null for the other kinds
     */
    private function __construct(public SegmentKind $kind, public string $text, public ?string $page = null)
    {
    }

    public static function text(string $text): self
    {
        return new self(SegmentKind::Text, $text);
    }

    public static function link(string $label, string $page): self
    {
        return new self(SegmentKind::Link, $label, $page);
    }

    public static function wanted(string $label): self
    {
        return new self(SegmentKind::Wanted, $label);
    }

    /**
     * @return array{kind: string, text: string, page: string|null}
     */
    public function toArray(): array
    {
        return ['kind' => $this->kind->value, 'text' => $this->text, 'page' => $this->page];
    }
}
