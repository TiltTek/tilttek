<?php

declare(strict_types=1);

namespace Tilttek\Collections;

use Tilttek\Collections\Exception\InvalidCollection;

/**
 * A set of items to bring together, worth its rewards once a member owns every item of it: its code, its translated
 * name, how it comes to a member, the rewards it declares, those of its foil set — a foil copy of every item —, and the
 * levels a member may redo it at, each consuming one copy of every item. The version names the set's levels for
 * `tilttek/sets`: a set whose items or levels change takes a new one.
 */
final readonly class ItemSet
{
    public const int MAX_REWARDS = 20;

    /**
     * The most levels a set is redone at, as the badges of a game on Steam.
     */
    public const int MAX_LEVELS = 5;

    public const int MAX_VERSION = 1_000_000;

    /**
     * The longest code of a set redone at levels, which `tilttek/sets` keeps with a prefix in 64 bytes.
     */
    public const int MAX_REDONE_CODE_LENGTH = 52;

    /**
     * @param list<Reward>   $rewards
     * @param list<SetLevel> $levels      from level 1 on, one after the other
     * @param list<Reward>   $foilRewards
     */
    public function __construct(
        public string $code,
        public Texts $name,
        public SetKind $kind = SetKind::Plain,
        public array $rewards = [],
        public array $levels = [],
        public array $foilRewards = [],
        public int $version = 1,
    ) {
        Names::check($code, 'set');

        if (\count($rewards) > self::MAX_REWARDS || \count($foilRewards) > self::MAX_REWARDS) {
            throw InvalidCollection::because(\sprintf('The set "%s" declares at most %d rewards, and as many for its foil set.', $code, self::MAX_REWARDS));
        }

        if (\count($levels) > self::MAX_LEVELS) {
            throw InvalidCollection::because(\sprintf('The set "%s" is redone at %d levels at most.', $code, self::MAX_LEVELS));
        }

        if ([] !== $levels && \strlen($code) > self::MAX_REDONE_CODE_LENGTH) {
            throw InvalidCollection::because(\sprintf('A set redone at levels has a code of at most %d bytes; "%s" is longer.', self::MAX_REDONE_CODE_LENGTH, $code));
        }

        foreach ($levels as $place => $level) {
            if ($level->number !== $place + 1) {
                throw InvalidCollection::because(\sprintf('The levels of "%s" go from 1 on, one after the other.', $code));
            }
        }

        if ($version < 1 || $version > self::MAX_VERSION) {
            throw InvalidCollection::because(\sprintf('The version of "%s" is 1 to %d; %d is not.', $code, self::MAX_VERSION, $version));
        }
    }

    /**
     * Whether a member may redo the set at levels.
     */
    public function isRedoable(): bool
    {
        return [] !== $this->levels;
    }
}
