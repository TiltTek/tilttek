<?php

declare(strict_types=1);

namespace Tilttek\GameNight\Choice;

/**
 * The games suggested when the night must end on time: those the publisher says end within the minutes, and, apart, those
 * whose playing time the catalogue does not know, for the host to judge.
 */
final readonly class TimedSuggestions
{
    /**
     * @param list<Suggestion> $inTime          the games that end within the minutes, in the order of {@see GameChooser::suggest()}
     * @param list<Suggestion> $unknownPlaytime the games without a playing time, in the same order
     */
    public function __construct(
        public array $inTime,
        public array $unknownPlaytime,
    ) {
    }
}
