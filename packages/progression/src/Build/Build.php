<?php

declare(strict_types=1);

namespace Tilttek\Progression\Build;

use Tilttek\Progression\Exception\InvalidProgression;
use Tilttek\Progression\Names;

/**
 * The ranks a character holds, or would hold, of the purchases of a catalog, by name. It says nothing of whether they
 * hold together: `Drafts` checks that against the catalog and the experience. It is immutable.
 */
final readonly class Build
{
    /**
     * @param array<string, int> $ranks the ranks above zero, by purchase name, sorted by name
     */
    private function __construct(
        public array $ranks,
    ) {
    }

    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * @param array<string, int> $ranks
     *
     * @throws InvalidProgression when a name is malformed, there are more than `Catalog::MAX_PURCHASES` of them, or a
     *                            rank is out of 0 to `Purchase::MAX_RANKS`
     */
    public static function of(array $ranks): self
    {
        if (\count($ranks) > Catalog::MAX_PURCHASES) {
            throw InvalidProgression::because(\sprintf('A build holds %d purchases at most.', Catalog::MAX_PURCHASES));
        }

        $build = self::empty();

        foreach ($ranks as $name => $rank) {
            $build = $build->with($name, $rank);
        }

        return $build;
    }

    /**
     * The ranks of a purchase, in place of those held; 0 takes it out.
     *
     * @throws InvalidProgression when the name is malformed, or the rank out of 0 to `Purchase::MAX_RANKS`
     */
    public function with(string $name, int $rank): self
    {
        Names::check($name, 'purchase');

        if ($rank < 0 || $rank > Purchase::MAX_RANKS) {
            throw InvalidProgression::because(\sprintf('A build holds 0 to %d ranks of purchase "%s".', Purchase::MAX_RANKS, $name));
        }

        $ranks = $this->ranks;
        unset($ranks[$name]);

        if ($rank > 0) {
            $ranks[$name] = $rank;
        }

        ksort($ranks, \SORT_STRING);

        return new self($ranks);
    }

    public function rank(string $name): int
    {
        return $this->ranks[$name] ?? 0;
    }

    /**
     * What the build costs in a catalog; a purchase the catalog does not declare costs nothing, `Drafts` refuses it.
     */
    public function cost(Catalog $catalog): int
    {
        $cost = 0;

        foreach ($this->ranks as $name => $rank) {
            if ($catalog->has($name)) {
                $cost += $catalog->purchase($name)->cost * $rank;
            }
        }

        return $cost;
    }
}
