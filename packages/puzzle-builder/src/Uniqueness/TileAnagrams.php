<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Uniqueness;

use Tilttek\PuzzleBuilder\Answer\AnswerNormalizer;
use Tilttek\PuzzleBuilder\Exception\InvalidAnswer;
use Tilttek\PuzzleBuilder\Exception\InvalidScenario;

/**
 * The words of a lexicon a team can spell with the letter tiles it was handed, every tile used once: a second word
 * from the tiles of `CHIEN`, `NICHE`, is a second solution, to accept or to rule out with a clue before the game.
 *
 * A tile may hold more than one letter, as `QU`. Tiles and words are compared once normalized by the
 * `AnswerNormalizer` of the puzzle — case, and accents unless it keeps them —, and two spellings of one word count once.
 */
final readonly class TileAnagrams
{
    public const int MAX_TILES = 50;

    /** The most letters on one tile. */
    public const int MAX_TILE = 4;

    public function __construct(
        private AnswerNormalizer $normalizer = new AnswerNormalizer(),
    ) {
    }

    /**
     * @param list<string>     $tiles   the tiles handed out, 1 to 50, each of 1 to 4 letters
     * @param iterable<string> $lexicon the words of the scenario, read once as they come; a word the normalizer
     *                                  refuses is not one
     *
     * @return list<string> each word spelled with every tile once, as the lexicon first spells it
     *
     * @throws InvalidScenario when the tiles are none or too many, or a tile is empty or too long
     */
    public function solutions(array $tiles, iterable $lexicon): array
    {
        if ([] === $tiles || \count($tiles) > self::MAX_TILES) {
            throw InvalidScenario::because(\sprintf('A team is handed 1 to %d tiles.', self::MAX_TILES));
        }

        $counts = [];

        foreach ($tiles as $tile) {
            $letters = $this->normalized($tile, 'A tile');

            if (mb_strlen($letters, 'UTF-8') > self::MAX_TILE) {
                throw InvalidScenario::because(\sprintf('A tile holds %d letters at most.', self::MAX_TILE));
            }

            $counts[$letters] = ($counts[$letters] ?? 0) + 1;
        }

        $signature = $this->signature(implode('', array_map(
            str_repeat(...),
            array_keys($counts),
            $counts,
        )));
        $found = [];

        foreach ($lexicon as $word) {
            try {
                $key = $this->normalizer->normalize($word);
            } catch (InvalidAnswer) {
                continue;
            }

            $failed = [];

            if (!isset($found[$key]) && $this->signature($key) === $signature && self::spells($key, 0, $counts, $failed)) {
                $found[$key] = $word;
            }
        }

        return array_values($found);
    }

    /**
     * The words other than the answer that the tiles spell: what the person who prepares the puzzle looks at.
     *
     * @param list<string>     $tiles
     * @param iterable<string> $lexicon
     *
     * @return list<string>
     *
     * @throws InvalidScenario when the answer or the tiles are refused
     */
    public function alternatives(array $tiles, string $answer, iterable $lexicon): array
    {
        $expected = $this->normalized($answer, 'The answer');

        return array_values(array_filter(
            $this->solutions($tiles, $lexicon),
            fn (string $word): bool => $this->normalizer->normalize($word) !== $expected,
        ));
    }

    /**
     * Whether the rest of a word, from a byte offset, is spelled by the tiles left. Each state that failed is kept, so
     * that the tiles laid in another order are not tried again: without it, `A` and `AA` tiles under a word that ends
     * wrong are tried in every order.
     *
     * @param array<array-key, int> $left
     * @param array<string, bool>   $failed
     */
    private static function spells(string $word, int $offset, array $left, array &$failed): bool
    {
        if ($offset === \strlen($word)) {
            return true;
        }

        // The tiles left tell how far the word is spelled already.
        $state = implode(',', $left);

        if ($failed[$state] ?? false) {
            return false;
        }

        foreach ($left as $tile => $copies) {
            $tile = (string) $tile;

            if ($copies > 0 && str_starts_with(substr($word, $offset), $tile)) {
                --$left[$tile];

                if (self::spells($word, $offset + \strlen($tile), $left, $failed)) {
                    return true;
                }

                ++$left[$tile];
            }
        }

        $failed[$state] = true;

        return false;
    }

    /**
     * @throws InvalidScenario when the text is refused by the normalizer
     */
    private function normalized(string $text, string $what): string
    {
        try {
            return $this->normalizer->normalize($text);
        } catch (InvalidAnswer $invalidAnswer) {
            throw InvalidScenario::because(\sprintf('%s is refused: %s', $what, $invalidAnswer->getMessage()));
        }
    }

    /**
     * The bytes of a text in order: a word the tiles spell has the signature of the tiles, which rules out most words
     * before they are spelled.
     */
    private function signature(string $text): string
    {
        $bytes = str_split($text);
        sort($bytes);

        return implode('', $bytes);
    }
}
