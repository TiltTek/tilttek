<?php

declare(strict_types=1);

namespace Tilttek\Flashcards\Internal;

use Normalizer;

/**
 * An answer reduced to its words: decomposed by NFKD, its nonspacing marks removed, case-folded, every run of what is
 * neither a letter nor a digit made one space, trimmed. "Épée !" and "epee" fold the same.
 *
 * @internal
 */
final class Fold
{
    private function __construct()
    {
    }

    /** The folded words of a text; a text that is not UTF-8 folds to nothing. */
    public static function words(string $text): string
    {
        $decomposed = Normalizer::normalize($text, Normalizer::FORM_KD);
        $bare = (string) preg_replace('/\p{Mn}+/u', '', \is_string($decomposed) ? $decomposed : $text);
        $folded = mb_convert_case($bare, \MB_CASE_FOLD, 'UTF-8');

        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $folded));
    }

    /** The digits of a folded text, in order. */
    public static function digits(string $folded): string
    {
        return (string) preg_replace('/\D+/', '', $folded);
    }
}
