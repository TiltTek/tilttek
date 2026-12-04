<?php

declare(strict_types=1);

namespace Tilttek\Flashcards;

use Tilttek\Flashcards\Internal\Fold;

/**
 * A typed answer compared with the back of a card: the same words once case, accents, punctuation and spaces are set
 * aside is exact; a slip of a letter or two, with every number right, is close; anything else is wrong. The verdict
 * offers an answer to the learner, who still chooses it.
 *
 * Bounded: answers longer than `MAX_CHARS` are only compared exactly, and the comparison costs at most
 * `MAX_CHARS` × 11 steps. Keeps nothing between two calls.
 */
final readonly class AnswerCheck
{
    /** The longest folded answer compared letter by letter. */
    public const int MAX_CHARS = 200;

    /** The most letters a close answer may differ by, whatever its length. */
    public const int MAX_SLIPS = 5;

    public function check(string $typed, string $expected): Verdict
    {
        $typed = Fold::words($typed);
        $expected = Fold::words($expected);

        // Text that is not UTF-8 folds to nothing. A typed answer with nothing left is far from any back, and comes out
        // wrong below.
        if ('' === $expected) {
            return Verdict::Wrong;
        }

        if ($typed === $expected) {
            return Verdict::Exact;
        }

        if (Fold::digits($typed) !== Fold::digits($expected)) {
            return Verdict::Wrong;
        }

        $typedChars = mb_str_split($typed);
        $expectedChars = mb_str_split($expected);
        $slips = self::slips(\count($expectedChars));

        if (\count($typedChars) > self::MAX_CHARS || \count($expectedChars) > self::MAX_CHARS || abs(\count($typedChars) - \count($expectedChars)) > $slips) {
            return Verdict::Wrong;
        }

        return $this->distance($typedChars, $expectedChars, $slips) <= $slips ? Verdict::Close : Verdict::Wrong;
    }

    /**
     * The typed answer compared with the back of a card in a locale.
     */
    public function checkCard(Flashcard $card, string $typed, string $locale = 'en'): Verdict
    {
        return $this->check($typed, $card->back($locale));
    }

    /**
     * The letters a close answer may differ by: none up to three letters, one for every six letters from four letters
     * on, at most five.
     */
    public static function slips(int $length): int
    {
        return $length <= 3 ? 0 : min(self::MAX_SLIPS, max(1, intdiv($length, 6)));
    }

    /**
     * The edit distance between two lists of characters — insertions, deletions and substitutions, one each —, computed
     * within a band of `$limit` around the diagonal: a distance beyond the limit comes out as some figure above
     * the limit, not always the exact one. The lists differ in length by `$limit` at most.
     *
     * @param list<string> $from
     * @param list<string> $to
     */
    private function distance(array $from, array $to, int $limit): int
    {
        $over = $limit + 1;
        $length = \count($to);
        $previous = range(0, min($length, $limit));

        foreach ($from as $i => $fromChar) {
            $row = $i + 1;
            $low = max(0, $row - $limit);
            $current = 0 === $low ? [$row] : [];

            for ($j = max(1, $low), $high = min($length, $row + $limit); $j <= $high; ++$j) {
                $current[$j] = min(
                    ($previous[$j] ?? $over) + 1,
                    ($current[$j - 1] ?? $over) + 1,
                    ($previous[$j - 1] ?? $over) + ($fromChar === $to[$j - 1] ? 0 : 1),
                );
            }

            $previous = $current;
        }

        return $previous[$length] ?? $over;
    }
}
