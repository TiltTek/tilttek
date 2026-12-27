<?php

declare(strict_types=1);

namespace Tilttek\RulesLookup;

/**
 * A single typing mistake between two folded words: a letter added, left out or replaced, or two neighbours swapped.
 *
 * @internal
 */
final class Typo
{
    public static function separates(string $typed, string $word): bool
    {
        // Read for every word of a store: most of them stop here, without a multibyte call. One mistake leaves the start
        // or the end of a word as it is.
        if ($typed === $word || ($typed[0] !== $word[0] && $typed[-1] !== $word[-1])) {
            return false;
        }

        $typedLetters = mb_str_split($typed);
        $wordLetters = mb_str_split($word);
        $place = 0;

        while (isset($typedLetters[$place], $wordLetters[$place]) && $typedLetters[$place] === $wordLetters[$place]) {
            ++$place;
        }

        $typedRest = \array_slice($typedLetters, $place);
        $wordRest = \array_slice($wordLetters, $place);

        return match (\count($typedRest) - \count($wordRest)) {
            1 => \array_slice($typedRest, 1) === $wordRest,
            -1 => $typedRest === \array_slice($wordRest, 1),
            0 => \array_slice($typedRest, 1) === \array_slice($wordRest, 1)
                || ([$typedRest[0], $typedRest[1] ?? null] === [$wordRest[1] ?? null, $wordRest[0]] && \array_slice($typedRest, 2) === \array_slice($wordRest, 2)),
            default => false,
        };
    }
}
