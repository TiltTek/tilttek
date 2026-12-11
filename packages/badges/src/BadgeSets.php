<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use Phil\Resource\ResourceReference;
use Tilttek\Badges\Exception\UnknownBadgeSet;
use Tilttek\Badges\Store\AwardStore;
use Tilttek\Sets\Exception\DefinitionConflict;
use Tilttek\Sets\Exception\UnknownSet;
use Tilttek\Sets\Holdings;
use Tilttek\Sets\Progress;
use Tilttek\Sets\SetDefinition;
use Tilttek\Sets\Sets;

/**
 * The sets of badges, kept by `tilttek/sets`: each set of the catalog defined at its version, and a member's progress
 * measured against the badges they hold. A completion is recorded once and stays, even when the set later grows; the
 * events of `tilttek/sets` tell it with the rewards declared.
 */
final readonly class BadgeSets
{
    public function __construct(
        private Catalog $catalog,
        private Sets $sets,
        private AwardStore $awards,
    ) {
    }

    /**
     * Defines the version of every set of the catalog that holds a published badge; returns how many versions were
     * new. A deployment calls it once its catalog changed.
     *
     * @throws DefinitionConflict when a set changed without a new version
     */
    public function define(): int
    {
        $defined = 0;

        foreach ($this->catalog->sets() as $set) {
            $definition = $this->catalog->definition($set->code);

            if ($definition instanceof SetDefinition && $this->sets->define($definition)) {
                ++$defined;
            }
        }

        return $defined;
    }

    /**
     * Where the member stands in a set, recording nothing.
     *
     * @throws UnknownBadgeSet
     * @throws UnknownSet      when the set was never defined
     */
    public function progress(ResourceReference $member, string $set): Progress
    {
        return $this->sets->progress($this->catalog->set($set)->code, $member, $this->holdings($member));
    }

    /**
     * Where the member stands in a set, its completion and its tiers recorded the first time they are reached.
     *
     * @throws UnknownBadgeSet
     * @throws UnknownSet      when the set was never defined
     */
    public function record(ResourceReference $member, string $set): Progress
    {
        return $this->sets->record($this->catalog->set($set)->code, $member, $this->holdings($member));
    }

    /**
     * Where the member stands in every set that holds a published badge, by code in the catalog's order, recording
     * nothing.
     *
     * @return array<string, Progress>
     *
     * @throws UnknownSet when a set was never defined
     */
    public function overview(ResourceReference $member): array
    {
        $holdings = $this->holdings($member);
        $progress = [];

        foreach ($this->catalog->sets() as $set) {
            if ($this->catalog->definition($set->code) instanceof SetDefinition) {
                $progress[$set->code] = $this->sets->progress($set->code, $member, $holdings);
            }
        }

        return $progress;
    }

    /**
     * Whether the member completed the catalog: every set that holds a published badge, once, under any version; the
     * additional sets do not count. False when there is no such set.
     *
     * @throws UnknownSet when a set was never defined
     */
    public function completed(ResourceReference $member): bool
    {
        $main = array_filter($this->overview($member), fn (string $code): bool => !$this->catalog->set($code)->additional, \ARRAY_FILTER_USE_KEY);

        return [] !== $main && array_all($main, static fn (Progress $progress): bool => $progress->completedOnce());
    }

    private function holdings(ResourceReference $member): Holdings
    {
        return Holdings::of(array_map(static fn (Award $award): string => $award->badge, $this->awards->of($member)));
    }
}
