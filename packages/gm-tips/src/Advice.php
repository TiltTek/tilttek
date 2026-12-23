<?php

declare(strict_types=1);

namespace Tilttek\GmTips;

/**
 * A tip picked for a situation, with the situations it was picked for.
 */
final readonly class Advice
{
    /**
     * @param non-empty-list<string> $matchedTags the tags of the tip that the situation named, in the order of the tip
     */
    public function __construct(public Tip $tip, public array $matchedTags)
    {
    }
}
