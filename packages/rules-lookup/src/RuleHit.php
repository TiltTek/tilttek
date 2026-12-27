<?php

declare(strict_types=1);

namespace Tilttek\RulesLookup;

use Tilttek\RpgSystems\Provenance;
use Tilttek\RulesLookup\Exception\InvalidQuery;

/**
 * A rule as a reader sees it in the results: its title and text in the reader's locale, its score, and the attribution
 * of its source — always given, so that a page never shows a rule without where it comes from.
 */
final readonly class RuleHit
{
    /** The shortest excerpt, in characters: room for a word and its neighbours. */
    public const int MIN_EXCERPT = 20;

    /** The longest excerpt, in characters. */
    public const int MAX_EXCERPT = 1_000;

    /**
     * @param string $attribution the notice of the rule's source: its attribution, or its title, then its licence
     */
    public function __construct(
        public Rule $rule,
        public string $title,
        public string $text,
        public string $attribution,
        public int $score = 0,
        private Excerpt $excerpt = new Excerpt(),
    ) {
    }

    /**
     * A short piece of the text around the word found, on one line, its words found marked; the start of the text when
     * only the title holds them, or for a rule that was not searched. An ellipsis, not counted in the length, stands
     * at each end that was cut.
     *
     * @return list<ExcerptPart> plain text, never HTML; empty for a rule without text
     *
     * @throws InvalidQuery when the length is not `MIN_EXCERPT` to `MAX_EXCERPT`
     */
    public function excerpt(int $length = 160): array
    {
        return $this->excerpt->of($this->text, $length);
    }

    public function provenance(): Provenance
    {
        return $this->rule->provenance;
    }
}
