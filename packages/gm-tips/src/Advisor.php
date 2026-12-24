<?php

declare(strict_types=1);

namespace Tilttek\GmTips;

use Tilttek\GmTips\Exception\InvalidTip;

/**
 * Picks the tips of a book that answer a situation.
 *
 * A tip is picked when it fits the moment and shares at least one tag with the situation. The tips that share more
 * tags come first; among those that share as many, the order is drawn from the seed and the identifier of each tip,
 * so the same seed gives the same order and another seed — the session, the day — varies the advice.
 */
final readonly class Advisor
{
    public const int MAX_LIMIT = 50;

    public function __construct(private TipBook $book)
    {
    }

    /**
     * @param int          $limit   1 to 50 tips at most
     * @param list<string> $exclude the identifiers of the tips not to give again, such as those already shown
     *
     * @return list<Advice>
     */
    public function advise(Situation $situation, int $limit = 3, string $seed = '', array $exclude = []): array
    {
        if ($limit < 1 || $limit > self::MAX_LIMIT) {
            throw InvalidTip::because(\sprintf('An advisor gives 1 to %d tips, not %d.', self::MAX_LIMIT, $limit));
        }

        $picked = [];

        foreach ($this->book->without(...$exclude)->all() as $tip) {
            $matched = $tip->tagsAmong($situation->tags);

            if ([] !== $matched && $tip->fits($situation->moment)) {
                $picked[] = [new Advice($tip, $matched), \count($matched), hash('xxh32', $seed."\0".$tip->id)];
            }
        }

        usort($picked, static function (array $a, array $b): int {
            $byTags = $b[1] <=> $a[1];

            // strcmp(), as `<=>` reads hashes such as 5255e296 and 18e14813 as numbers.
            return 0 === $byTags ? strcmp($a[2], $b[2]) : $byTags;
        });

        return array_map(static fn (array $entry): Advice => $entry[0], \array_slice($picked, 0, $limit));
    }
}
