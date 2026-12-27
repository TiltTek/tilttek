<?php

declare(strict_types=1);

namespace Tilttek\RulesLookup;

use Tilttek\RulesLookup\Exception\InvalidQuery;

/**
 * Cuts a text around the words a search found, and marks them.
 *
 * @internal `RuleHit::excerpt()` is its public face
 */
final readonly class Excerpt
{
    /** A letter or a digit, with the marks that follow it. */
    private const string WORD = '/[\p{L}\p{N}\p{M}]+/u';

    /**
     * @param list<string> $words folded
     * @param ?string      $start the folded word that also stands for the words it starts
     */
    public function __construct(private array $words = [], private ?string $start = null)
    {
    }

    /**
     * @return list<ExcerptPart>
     *
     * @throws InvalidQuery when the length is out of its bounds
     */
    public function of(string $text, int $length): array
    {
        if ($length < RuleHit::MIN_EXCERPT || $length > RuleHit::MAX_EXCERPT) {
            throw InvalidQuery::because(\sprintf('An excerpt holds %d to %d characters, not %d.', RuleHit::MIN_EXCERPT, RuleHit::MAX_EXCERPT, $length));
        }

        $line = trim((string) preg_replace('/\s+/u', ' ', $text));
        [$start, $end] = $this->window($line, $length);

        return $this->marked(($start > 0 ? '…' : '').mb_substr($line, $start, $end - $start).($end < mb_strlen($line) ? '…' : ''));
    }

    /**
     * Where the excerpt starts and ends, in characters: a third of it before the longest word found, whole words when
     * the text has spaces.
     *
     * @return array{int, int}
     */
    private function window(string $line, int $length): array
    {
        [$before, $word] = $this->bestWord($line);
        $found = mb_strlen($before);
        $foundEnd = $found + mb_strlen($word);
        $total = mb_strlen($line);

        $lead = min(intdiv($length, 3), max(0, $length - mb_strlen($word)));
        $start = max(0, min($found - $lead, $total - $length));
        $end = min($total, $start + $length);

        // The first space from the character before the start, and the last one up to the character after the end.
        $space = mb_strpos(mb_substr($before, $start - 1), ' ');
        $start += false === $space ? 0 : $space;

        if ($end < $total) {
            $space = mb_strrpos(mb_substr($line, $foundEnd, max(0, $end - $foundEnd + 1)), ' ');
            $end = false === $space ? $end : $foundEnd + $space;
        }

        return [$start, $end];
    }

    /**
     * The first of the longest words searched that the text holds, after the text before it; two empty strings when it
     * holds none. A search of "the cover" is shown around "cover".
     *
     * @return array{string, string}
     */
    private function bestWord(string $line): array
    {
        preg_match_all(self::WORD, $line, $matches, \PREG_OFFSET_CAPTURE);
        $longest = 0;
        $best = ['', ''];

        foreach ($matches[0] as [$word, $offset]) {
            $searched = $this->searchedLength($word);

            if ($searched > $longest) {
                $longest = $searched;
                $best = [substr($line, 0, $offset), $word];
            }
        }

        return $best;
    }

    /**
     * @return list<ExcerptPart>
     */
    private function marked(string $text): array
    {
        preg_match_all(self::WORD, $text, $matches, \PREG_OFFSET_CAPTURE);
        $parts = [];
        $written = 0;

        foreach ($matches[0] as [$word, $offset]) {
            if (0 === $this->searchedLength($word)) {
                continue;
            }

            if ($offset > $written) {
                $parts[] = new ExcerptPart(substr($text, $written, $offset - $written));
            }

            $parts[] = new ExcerptPart($word, true);
            $written = $offset + \strlen($word);
        }

        if ($written < \strlen($text)) {
            $parts[] = new ExcerptPart(substr($text, $written));
        }

        return $parts;
    }

    /**
     * The length of the longest word searched that this word of the text answers; 0 when it answers none.
     */
    private function searchedLength(string $word): int
    {
        $length = 0;

        foreach (Folding::words($word) as $folded) {
            if (\in_array($folded, $this->words, true)) {
                $length = max($length, mb_strlen($folded));
            } elseif (null !== $this->start && str_starts_with($folded, $this->start)) {
                $length = max($length, mb_strlen($this->start));
            }
        }

        return $length;
    }
}
