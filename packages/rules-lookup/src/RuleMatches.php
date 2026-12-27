<?php

declare(strict_types=1);

namespace Tilttek\RulesLookup;

/**
 * One page of the rules a store found for a query, best first, and how many it found in all.
 */
final readonly class RuleMatches
{
    /**
     * @param list<RuleMatch>                       $matches    the page asked for, best first
     * @param int                                   $total      how many rules answer the query, on every page
     * @param array<string, non-empty-list<string>> $closeWords when nothing answered the words as typed, the folded words
     *                                                          of the store searched beside each of them
     */
    public function __construct(public array $matches, public int $total, public array $closeWords = [])
    {
    }
}
