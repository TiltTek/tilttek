<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

/**
 * Whether a character may craft a recipe in a context, and if not, why, in sentences to show them.
 */
final readonly class Eligibility
{
    /**
     * @param list<string> $reasons
     */
    private function __construct(
        public array $reasons,
    ) {
    }

    public static function of(LarpRecipe $rules, Skills $skills, CraftingContext $context): self
    {
        $reasons = [];

        if (!$rules->window->allows($context->moment)) {
            $reasons[] = CraftingWindow::Field === $rules->window
                ? \sprintf('The recipe "%s" is crafted on the field, during a game.', $rules->recipe)
                : \sprintf('The recipe "%s" is crafted between two games.', $rules->recipe);
        }

        if (null !== $rules->workshop && $rules->workshop !== $context->workshop) {
            $reasons[] = \sprintf('The recipe "%s" is crafted at the workshop "%s".', $rules->recipe, $rules->workshop);
        }

        foreach ($rules->skills as $skill) {
            if (!$skills->meets($skill)) {
                $reasons[] = \sprintf('The recipe "%s" asks for the skill "%s" at level %d; the character has level %d.', $rules->recipe, $skill->skill, $skill->level, $skills->level($skill->skill));
            }
        }

        return new self($reasons);
    }

    public function isEligible(): bool
    {
        return [] === $this->reasons;
    }
}
