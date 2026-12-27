<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Http;

use Tilttek\GameNight\Choice\Suggestion;

/**
 * A game suggested, with the names of those who can bring it.
 *
 * @internal
 */
final readonly class SuggestionLine
{
    /**
     * @param list<string> $owners   their names
     * @param bool         $proposed whether it is in the vote already
     */
    public function __construct(
        public Suggestion $suggestion,
        public array $owners,
        public bool $proposed,
    ) {
    }
}
