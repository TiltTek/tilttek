<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker;

/**
 * Where a model stands on its way from the box to the shelf, in the order a hobbyist goes through them.
 */
enum Stage: string
{
    /** Still on its sprue, or in its blister. */
    case Unassembled = 'unassembled';

    case Assembled = 'assembled';

    case Primed = 'primed';

    case Painted = 'painted';

    /** Painted and on its finished base: nothing left to do. */
    case Based = 'based';

    /** The place of the stage on the way, from 0 for a model still on its sprue. */
    public function step(): int
    {
        return match ($this) {
            self::Unassembled => 0,
            self::Assembled => 1,
            self::Primed => 2,
            self::Painted => 3,
            self::Based => 4,
        };
    }

    /** Whether the model counts as painted: the paint is on, its base may still wait. */
    public function isPainted(): bool
    {
        return $this->step() >= self::Painted->step();
    }

    public static function last(): self
    {
        return self::Based;
    }
}
