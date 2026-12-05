<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;

/**
 * The rules of the game for one recipe of the book: the skills it asks for, the workshop it is crafted in — a forge, a
 * laboratory —, the minutes of game time one repetition takes, and when it may be crafted. A recipe without rules
 * asks for nothing, takes no time and is crafted on the field.
 */
final readonly class LarpRecipe
{
    /** The most skills a recipe asks for. */
    public const int MAX_SKILLS = 8;

    /** The most minutes of game time one repetition takes: a whole day. */
    public const int MAX_MINUTES = 1440;

    /** The keys of a recipe's configuration that belong to its rules, not to `tilttek/crafting`. */
    public const array KEYS = ['skills', 'workshop', 'minutes', 'window'];

    /**
     * @param list<SkillRequirement> $skills
     *
     * @throws InvalidLarpCrafting
     */
    public function __construct(
        public string $recipe,
        public array $skills = [],
        public ?string $workshop = null,
        public int $minutes = 0,
        public CraftingWindow $window = CraftingWindow::Field,
    ) {
        Text::code($recipe, 'a recipe');

        if (\count($skills) > self::MAX_SKILLS) {
            throw InvalidLarpCrafting::because(\sprintf('The recipe "%s" asks for at most %d skills; it asks for %d.', $recipe, self::MAX_SKILLS, \count($skills)));
        }

        $seen = [];

        foreach ($skills as $skill) {
            if (\in_array($skill->skill, $seen, true)) {
                throw InvalidLarpCrafting::because(\sprintf('The recipe "%s" asks for the skill "%s" twice.', $recipe, $skill->skill));
            }

            $seen[] = $skill->skill;
        }

        if (null !== $workshop) {
            Text::code($workshop, 'a workshop');
        }

        if ($minutes < 0 || $minutes > self::MAX_MINUTES) {
            throw InvalidLarpCrafting::because(\sprintf('A repetition of the recipe "%s" takes 0 to %d minutes of game time; it takes %d.', $recipe, self::MAX_MINUTES, $minutes));
        }
    }

    /**
     * Reads the rules of a recipe from the keys of its configuration that hold them:
     *
     * ```php
     * ['skills' => ['smithing' => 3], 'workshop' => 'forge', 'minutes' => 30, 'window' => 'field']
     * ```
     *
     * @param array<mixed> $rules the keys `skills`, `workshop`, `minutes` and `window`, each left out at will
     *
     * @throws InvalidLarpCrafting
     */
    public static function fromArray(string $recipe, array $rules): self
    {
        $skills = $rules['skills'] ?? [];

        if (!\is_array($skills)) {
            throw InvalidLarpCrafting::because(\sprintf('The skills of the recipe "%s" are a map of skills to levels.', $recipe));
        }

        $requirements = [];

        foreach ($skills as $skill => $level) {
            if (!\is_string($skill) || !\is_int($level)) {
                throw InvalidLarpCrafting::because(\sprintf('The skills of the recipe "%s" are a map of skills to levels.', $recipe));
            }

            $requirements[] = new SkillRequirement($skill, $level);
        }

        $workshop = $rules['workshop'] ?? null;
        $minutes = $rules['minutes'] ?? 0;
        $window = $rules['window'] ?? CraftingWindow::Field->value;
        $window = \is_string($window) ? CraftingWindow::tryFrom($window) : null;

        if ((null !== $workshop && !\is_string($workshop)) || !\is_int($minutes) || null === $window) {
            throw InvalidLarpCrafting::because(\sprintf('The rules of the recipe "%s" name a workshop by its code, minutes as an integer and a window "field", "downtime" or "both".', $recipe));
        }

        return new self($recipe, $requirements, $workshop, $minutes, $window);
    }

    /**
     * The rules of a recipe the book holds without any: no skill, no workshop, no time, on the field.
     *
     * @throws InvalidLarpCrafting
     */
    public static function none(string $recipe): self
    {
        return new self($recipe);
    }

    /**
     * Writes the rules back to the keys `fromArray()` reads, every value spelled out.
     *
     * @return array{skills: array<string, int>, workshop: ?string, minutes: int, window: string}
     */
    public function toArray(): array
    {
        $skills = [];

        foreach ($this->skills as $skill) {
            $skills[$skill->skill] = $skill->level;
        }

        return ['skills' => $skills, 'workshop' => $this->workshop, 'minutes' => $this->minutes, 'window' => $this->window->value];
    }

    /**
     * Whether crafting takes game time: the ingredients are taken at the start and the items given once ready.
     */
    public function isTimed(): bool
    {
        return $this->minutes > 0;
    }
}
