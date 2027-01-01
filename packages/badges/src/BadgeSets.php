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
 *
 * A progress may be sent to the member it is about, so it never holds the code of a hidden badge they have not earned:
 * `SECRET-1`, `SECRET-2`… stand for them, and every count stays right.
 */
final readonly class BadgeSets
{
    /**
     * What starts the name standing for a hidden badge; the code of a badge starts with a lower-case letter.
     */
    public const string SECRET = 'SECRET-';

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
     * Whether a member of a progress stands for a hidden badge, which has no page, no name and no link to show.
     */
    public static function isSecret(string $code): bool
    {
        return str_starts_with($code, self::SECRET);
    }

    /**
     * Where the member stands in a set, recording nothing.
     *
     * @throws UnknownBadgeSet
     * @throws UnknownSet      when the set was never defined
     */
    public function progress(ResourceReference $member, string $set): Progress
    {
        $holdings = $this->holdings($member);

        return $this->withoutSecrets($this->sets->progress($this->catalog->set($set)->code, $member, $holdings), $holdings);
    }

    /**
     * Where the member stands in a set, its completion and its tiers recorded the first time they are reached.
     *
     * @throws UnknownBadgeSet
     * @throws UnknownSet      when the set was never defined
     */
    public function record(ResourceReference $member, string $set): Progress
    {
        $holdings = $this->holdings($member);

        return $this->withoutSecrets($this->sets->record($this->catalog->set($set)->code, $member, $holdings), $holdings);
    }

    /**
     * Where the member stands in every set that holds a published badge, by code in the catalog's order, recording
     * nothing. A set whose badges are all hidden and not earned is left out.
     *
     * @return array<string, Progress>
     *
     * @throws UnknownSet when a set was never defined
     */
    public function overview(ResourceReference $member): array
    {
        return array_filter($this->all($member), static fn (Progress $progress): bool => [] !== $progress->completions
            || [] !== $progress->evaluation->owned
            || array_any($progress->evaluation->missing, static fn (string $code): bool => !self::isSecret($code)));
    }

    /**
     * Whether the member completed the catalog: every set that holds a published badge, once, under any version; the
     * additional sets do not count. False when there is no such set.
     *
     * @throws UnknownSet when a set was never defined
     */
    public function completed(ResourceReference $member): bool
    {
        $main = array_filter($this->all($member), fn (string $code): bool => !$this->catalog->set($code)->additional, \ARRAY_FILTER_USE_KEY);

        return [] !== $main && array_all($main, static fn (Progress $progress): bool => $progress->completedOnce());
    }

    /**
     * @return array<string, Progress>
     */
    private function all(ResourceReference $member): array
    {
        $holdings = $this->holdings($member);
        $progress = [];

        foreach ($this->catalog->sets() as $set) {
            if ($this->catalog->definition($set->code) instanceof SetDefinition) {
                $progress[$set->code] = $this->withoutSecrets($this->sets->progress($set->code, $member, $holdings), $holdings);
            }
        }

        return $progress;
    }

    /**
     * The same progress, a hidden badge not held replaced in the definition too, which lists every member of the set.
     */
    private function withoutSecrets(Progress $progress, Holdings $holdings): Progress
    {
        $set = $progress->evaluation->set;
        $names = [];

        foreach ($this->catalog->all() as $badge) {
            if ($badge->hidden && 0 === $holdings->levelOf($badge->code) && \in_array($badge->code, $set->members, true)) {
                $names[$badge->code] = self::SECRET.(\count($names) + 1);
            }
        }

        if ([] === $names) {
            return $progress;
        }

        $rename = static fn (string $code): string => $names[$code] ?? $code;
        $shown = new SetDefinition($set->code, $set->version, array_map($rename, $set->members), $set->tiers, $set->rewards, array_map($rename, $set->retired));

        return new Progress($shown->evaluate($holdings), $progress->completions, $progress->recorded);
    }

    private function holdings(ResourceReference $member): Holdings
    {
        return Holdings::of(array_map(static fn (Award $award): string => $award->badge, $this->awards->of($member)));
    }
}
