<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki;

use Tilttek\CampaignWiki\Exception\InvalidWiki;
use Tilttek\CampaignWiki\Internal\Text;

/**
 * Reads the mentions of a text: `[[Name]]` names a page, `[[Name|text shown]]` names it under another text. A name is 1
 * to 150 characters without brackets, "|" or line breaks; anything else between brackets stays text. The reading is one
 * pass, without backtracking over the text: its cost grows with the length of the text, whatever it holds.
 */
final class Mentions
{
    /** A mention: a name without brackets, "|" or line breaks, then an optional text shown without brackets or line breaks. */
    private const string MENTION = '/\[\[([^\[\]|\n\r]{1,150})(?:\|([^\[\]\n\r]{0,150}))?\]\]/u';

    private function __construct()
    {
    }

    /**
     * The text cut into its plain pieces and its mentions, in their order: joined back, with each mention's source, they
     * give the text read. Two plain pieces never follow each other.
     *
     * @return list<string|Mention>
     *
     * @throws InvalidWiki when the text is not UTF-8
     */
    public static function split(string $text): array
    {
        if (1 !== preg_match('//u', $text)) {
            throw InvalidWiki::because('A text to read mentions in is UTF-8.');
        }

        preg_match_all(self::MENTION, $text, $matches, \PREG_SET_ORDER | \PREG_OFFSET_CAPTURE);

        $parts = [];
        $at = 0;

        foreach ($matches as $match) {
            [$source, $offset] = $match[0];
            $name = trim($match[1][0]);
            $label = trim($match[2][0] ?? '');
            $label = '' === $label ? $name : $label;

            if (!Text::isName($name) || !Text::isName($label)) {
                continue;
            }

            if ($offset > $at) {
                $parts[] = substr($text, $at, $offset - $at);
            }

            $parts[] = new Mention($name, $label, $source);
            $at = $offset + \strlen($source);
        }

        if ($at < \strlen($text)) {
            $parts[] = substr($text, $at);
        }

        return $parts;
    }

    /**
     * The mentions of the text, in their order.
     *
     * @return list<Mention>
     *
     * @throws InvalidWiki when the text is not UTF-8
     */
    public static function of(string $text): array
    {
        return array_values(array_filter(self::split($text), static fn (string|Mention $part): bool => $part instanceof Mention));
    }
}
