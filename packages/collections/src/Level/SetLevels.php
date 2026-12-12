<?php

declare(strict_types=1);

namespace Tilttek\Collections\Level;

use Phil\Resource\ResourceReference;
use Tilttek\Collections\Collections;
use Tilttek\Collections\Copy;
use Tilttek\Collections\Exception\CollectionRefused;
use Tilttek\Collections\Exception\NotFound;
use Tilttek\Collections\Item;
use Tilttek\Collections\Reward;
use Tilttek\Collections\SetLevel;
use Tilttek\Sets\Completion;
use Tilttek\Sets\Exception\DefinitionConflict;
use Tilttek\Sets\Exception\UnknownSet;
use Tilttek\Sets\Holdings;
use Tilttek\Sets\Progress;
use Tilttek\Sets\Reward as SetReward;
use Tilttek\Sets\SetDefinition;
use Tilttek\Sets\Sets;
use Tilttek\Sets\Tier;

/**
 * The sets a member redoes at levels, kept by `tilttek/sets`, as the badges of a game on Steam: reaching a level gives
 * up one copy of every item of the set — the member's decision, never the site's —, and its reward is told once by the
 * `TierReached` event of `tilttek/sets`. Each set redone is defined in `tilttek/sets` under its code prefixed by
 * `collections.`, apart from the sets of badges, with one tier per level and no reward of its own: the first
 * completion of the set stays told by the `CollectionObserver`.
 */
final readonly class SetLevels
{
    /**
     * What sets the code of a collection apart from those of badges in `tilttek/sets`.
     */
    public const string PREFIX = 'collections.';

    /**
     * What a tier of a set redone is named after: `level-1`, `level-2`….
     */
    public const string TIER_PREFIX = 'level-';

    public function __construct(
        private Collections $collections,
        private Sets $sets,
    ) {
    }

    /**
     * The code of a set of the collections in `tilttek/sets`.
     */
    public static function code(string $set): string
    {
        return self::PREFIX.$set;
    }

    /**
     * The definition of a set redone at levels, as `tilttek/sets` keeps it; null when the set is not redone at levels
     * or holds no item yet. Level `n` is the tier `level-n`, reached when every item is held at level `n + 1`.
     *
     * @throws NotFound when the catalog has no such set
     */
    public function definition(string $set): ?SetDefinition
    {
        $catalog = $this->collections->catalog->catalog();
        $itemSet = $catalog->set($set);
        $items = $catalog->itemsOf($set);

        if (!$itemSet->isRedoable() || [] === $items) {
            return null;
        }

        return new SetDefinition(
            self::code($set),
            $itemSet->version,
            array_map(static fn (Item $item): string => $item->code, $items),
            array_map(static fn (SetLevel $level): Tier => new Tier(self::TIER_PREFIX.$level->number, $level->number + 1, null, self::rewards($level->rewards)), $itemSet->levels),
        );
    }

    /**
     * Defines the version of every set of the catalog redone at levels; returns how many versions were new. A
     * deployment calls it once its catalog changed.
     *
     * @throws DefinitionConflict when a set changed without a new version
     */
    public function define(): int
    {
        $defined = 0;

        foreach ($this->collections->catalog->catalog()->sets() as $set) {
            $definition = $this->definition($set->code);

            if ($definition instanceof SetDefinition && $this->sets->define($definition)) {
                ++$defined;
            }
        }

        return $defined;
    }

    /**
     * The highest level the member reached in a set, 0 before the first.
     *
     * @throws UnknownSet when the set was never defined
     */
    public function level(ResourceReference $member, string $set): int
    {
        return \count(array_filter(
            $this->sets->progress(self::code($set), $member, Holdings::none())->completions,
            static fn (Completion $completion): bool => !$completion->isOfSet(),
        ));
    }

    /**
     * Redoes a set at a level: gives up one copy of every item of it — a plain copy before a foil one, the oldest
     * first — and records the level, told with its rewards. Asking again for a level the member reached gives up
     * nothing. Run it in a transaction of the store when the member may redo the same set twice at the same moment.
     *
     * @throws NotFound          when the catalog has no such set
     * @throws CollectionRefused when the set is not redone at levels, the level is not the next one, or the member
     *                           lacks an item of the set
     * @throws UnknownSet        when the set was never defined
     */
    public function redo(ResourceReference $member, string $set, int $level): Progress
    {
        $catalog = $this->collections->catalog->catalog();
        $itemSet = $catalog->set($set);
        $items = array_map(static fn (Item $item): string => $item->code, $catalog->itemsOf($set));

        if (!$itemSet->isRedoable() || [] === $items) {
            throw CollectionRefused::because(\sprintf('The set "%s" is not redone at levels.', $set));
        }

        $reached = $this->level($member, $set);

        if ($level >= 1 && $level <= $reached) {
            return $this->sets->progress(self::code($set), $member, $this->holdings($items, $reached));
        }

        if ($level !== $reached + 1 || $level > \count($itemSet->levels)) {
            throw CollectionRefused::because(\sprintf('The next level of "%s" is %d, out of %d; %d is not.', $set, $reached + 1, \count($itemSet->levels), $level));
        }

        $this->collections->consume($member, $this->given($member, $set, $items));

        return $this->sets->record(self::code($set), $member, $this->holdings($items, $level));
    }

    /**
     * One copy of each item the member gives up: a plain one before a foil one, the oldest first.
     *
     * @param list<string> $items
     *
     * @return list<string>
     */
    private function given(ResourceReference $member, string $set, array $items): array
    {
        $copies = $this->collections->copiesOf($member);
        usort($copies, static fn (Copy $a, Copy $b): int => $a->foil <=> $b->foil);
        $given = [];

        foreach ($items as $item) {
            $copy = array_find($copies, static fn (Copy $copy): bool => $copy->item === $item)
                ?? throw CollectionRefused::because(\sprintf('Redoing "%s" gives up a copy of "%s", which "%s" does not have.', $set, $item, $member->toString()));
            $given[] = $copy->id;
        }

        return $given;
    }

    /**
     * Every item held at the level after the one reached, so that the tiers up to it are.
     *
     * @param list<string> $items
     */
    private function holdings(array $items, int $level): Holdings
    {
        return Holdings::withLevels(array_fill_keys($items, $level + 1));
    }

    /**
     * @param list<Reward> $rewards
     *
     * @return list<SetReward>
     */
    private static function rewards(array $rewards): array
    {
        return array_map(static fn (Reward $reward): SetReward => new SetReward($reward->kind, $reward->code, $reward->amount), $rewards);
    }
}
