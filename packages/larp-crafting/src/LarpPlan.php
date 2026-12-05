<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

use Tilttek\Crafting\Plan;

/**
 * What crafting a recipe would take, from `tilttek/crafting`, with the rules of the game: whether the character may
 * craft it here and the minutes of game time it would take.
 */
final readonly class LarpPlan
{
    public function __construct(
        public Plan $plan,
        public LarpRecipe $rules,
        public Eligibility $eligibility,
    ) {
    }

    /**
     * Whether the craft may start now: the items are held and the character may craft it here.
     */
    public function isStartable(): bool
    {
        return $this->plan->isCraftable() && $this->eligibility->isEligible();
    }

    /**
     * The minutes of game time the whole craft takes, every repetition counted.
     */
    public function minutes(): int
    {
        return $this->rules->minutes * $this->plan->times;
    }
}
