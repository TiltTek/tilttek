<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use Psr\Clock\ClockInterface;
use Tilttek\Badges\Contract\Holders;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Exception\UnknownBadge;

/**
 * Who holds the badges of the catalog: the rarity of each, out of the members active over the period of the scale, and
 * the check that a badge leaves the catalog only when no one holds it — one that is held is archived instead.
 *
 * A rarity is counted when it is asked for: an application keeps `rarities()` in its cache, rather than counting at
 * each page. A draft badge has no rarity.
 */
final readonly class Census
{
    public function __construct(
        private Catalog $catalog,
        private Holders $holders,
        private ClockInterface $clock,
        private RarityScale $scale = new RarityScale(),
    ) {
    }

    /**
     * @throws UnknownBadge
     */
    public function rarity(string $code): Rarity
    {
        $badge = $this->catalog->get($code);

        if ($badge->draft) {
            return new Rarity($code, 0, 0);
        }

        $since = $this->clock->now()->sub($this->scale->period);

        return $this->measure($code, $this->holders->holding($code, $since), $this->holders->active($since));
    }

    /**
     * The rarity of every badge but the drafts, by code in the catalog's order.
     *
     * @return array<string, Rarity>
     */
    public function rarities(): array
    {
        $since = $this->clock->now()->sub($this->scale->period);
        $members = $this->holders->active($since);
        $rarities = [];

        foreach ($this->catalog->all() as $badge) {
            if (!$badge->draft) {
                $rarities[$badge->code] = $this->measure($badge->code, $this->holders->holding($badge->code, $since), $members);
            }
        }

        return $rarities;
    }

    /**
     * Checks that the catalog that replaces this one keeps every badge someone holds: removing it would take it from
     * them, where archiving it keeps it theirs.
     *
     * @throws InvalidBadge when a badge left out of the next catalog is held
     */
    public function assertRemovable(Catalog $next): void
    {
        foreach ($this->catalog->all() as $badge) {
            if ($next->has($badge->code)) {
                continue;
            }

            $holding = $this->holders->holding($badge->code);

            if ($holding > 0) {
                throw InvalidBadge::because(\sprintf('The badge "%s" is held by %d members: archive it rather than remove it.', $badge->code, $holding));
            }
        }
    }

    private function measure(string $code, int $holders, int $members): Rarity
    {
        if ($members < $this->scale->minimumMembers || $holders < $this->scale->minimumHolders) {
            return new Rarity($code, $holders, $members);
        }

        $percent = round(min(100.0, 100 * $holders / $members), 1);

        return new Rarity($code, $holders, $members, $percent, $this->scale->label($percent));
    }
}
