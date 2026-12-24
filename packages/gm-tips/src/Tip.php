<?php

declare(strict_types=1);

namespace Tilttek\GmTips;

use Tilttek\GmTips\Exception\InvalidTip;

/**
 * One piece of advice for the game master: short enough to read at the table, tagged with the situations it answers
 * and the moments of the session it fits.
 */
final readonly class Tip
{
    public string $id;

    public string $title;

    /** Plain text; the application escapes it like any other text when it renders it. */
    public string $advice;

    /** @var non-empty-list<string> */
    public array $tags;

    /** @var list<Moment> empty when the tip fits any moment */
    public array $moments;

    /**
     * @param array<array-key, string> $tags    the situations it answers, at least one; a repeated tag counts once
     * @param list<Moment>             $moments the moments it fits, none for any
     * @param list<Source>             $sources the works it draws on
     */
    public function __construct(string $id, string $title, string $advice, array $tags, array $moments = [], public array $sources = [])
    {
        $this->id = Guard::slug($id, 'The identifier of a tip');
        $this->title = Guard::text($title, 'The title of a tip', Guard::MAX_LINE_BYTES);
        $this->advice = Guard::text($advice, 'The advice of a tip', Guard::MAX_ADVICE_BYTES);
        $tags = Guard::slugs($tags, 'A tag');

        if ([] === $tags) {
            throw InvalidTip::because(\sprintf('The tip "%s" has no tag: it would answer no situation.', $id));
        }

        $this->tags = $tags;
        $byValue = [];

        foreach ($moments as $moment) {
            $byValue[$moment->value] = $moment;
        }

        $this->moments = array_values($byValue);
    }

    public function fits(Moment $moment): bool
    {
        return [] === $this->moments || \in_array($moment, $this->moments, true);
    }

    /**
     * @param list<string> $tags
     *
     * @return list<string> the tags of the tip among those given, in the order of the tip
     */
    public function tagsAmong(array $tags): array
    {
        return array_values(array_intersect($this->tags, $tags));
    }
}
