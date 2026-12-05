<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

use Tilttek\Crafting\Contract\ConsumptionPolicy;
use Tilttek\Crafting\Exception\InvalidRecipe;
use Tilttek\Crafting\Recipe;
use Tilttek\Crafting\RecipeBook;
use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;
use Tilttek\LarpCrafting\Exception\LarpCraftRefused;

/**
 * The recipe book of `tilttek/crafting` and the rules of the game for its recipes, read from one configuration: each
 * recipe carries its ingredients and outputs, and at will its skills, workshop, minutes and window.
 */
final readonly class LarpRecipeBook
{
    /** @var array<string, LarpRecipe> */
    private array $rules;

    /**
     * @param list<LarpRecipe> $rules the rules of the recipes that have some
     *
     * @throws InvalidLarpCrafting when a rule names a recipe the book does not hold, or one recipe twice
     */
    public function __construct(
        public RecipeBook $book,
        array $rules = [],
    ) {
        $byRecipe = [];

        foreach ($rules as $rule) {
            if (!$book->has($rule->recipe)) {
                throw InvalidLarpCrafting::because(\sprintf('The rules name the recipe "%s", which the book does not hold.', $rule->recipe));
            }

            if (isset($byRecipe[$rule->recipe])) {
                throw InvalidLarpCrafting::because(\sprintf('The rules of the recipe "%s" are given twice.', $rule->recipe));
            }

            $byRecipe[$rule->recipe] = $rule;
        }

        $this->rules = $byRecipe;
    }

    /**
     * Reads the book and its rules from the plain values of `RecipeBook::fromArray()`, each recipe with the keys
     * `skills`, `workshop`, `minutes` and `window` at will:
     *
     * ```php
     * ['recipes' => [
     *     'iron-sword' => [
     *         'ingredients' => [['tag' => 'metal', 'quantity' => 2], ['item' => 'anvil', 'consumed' => false]],
     *         'outputs' => [['item' => 'iron-sword']],
     *         'skills' => ['smithing' => 3],
     *         'workshop' => 'forge',
     *         'minutes' => 30,
     *         'window' => 'field',          // or 'downtime', 'both'; 'field' when left out
     *     ],
     * ]]
     * ```
     *
     * @param array<mixed> $definition
     *
     * @throws InvalidLarpCrafting the refusals of `tilttek/crafting` wrapped
     */
    public static function fromArray(array $definition, ?ConsumptionPolicy $policy = null): self
    {
        $recipes = $definition['recipes'] ?? null;
        $rules = [];

        if (\is_array($recipes)) {
            foreach ($recipes as $code => $recipe) {
                if (!\is_string($code) || !\is_array($recipe)) {
                    throw InvalidLarpCrafting::because('The recipes of a book are a map of codes to recipes.');
                }

                $own = array_intersect_key($recipe, array_flip(LarpRecipe::KEYS));

                if ([] !== $own) {
                    $rules[] = LarpRecipe::fromArray($code, $own);
                }

                $recipes[$code] = array_diff_key($recipe, $own);
            }

            $definition['recipes'] = $recipes;
        }

        try {
            $book = RecipeBook::fromArray($definition, $policy);
        } catch (InvalidRecipe $invalidRecipe) {
            throw InvalidLarpCrafting::because($invalidRecipe->getMessage(), $invalidRecipe);
        }

        return new self($book, $rules);
    }

    /**
     * Writes the book and its rules back to the plain values `fromArray()` reads, every value spelled out; the rules of
     * a recipe without any are left out.
     *
     * @return array{recipes: array<string, array<string, mixed>>}
     */
    public function toArray(): array
    {
        $recipes = $this->book->toArray()['recipes'];

        foreach ($this->rules as $code => $rule) {
            $recipes[$code] = [...$recipes[$code], ...$rule->toArray()];
        }

        return ['recipes' => $recipes];
    }

    /**
     * The recipe of the book under its code.
     *
     * @throws LarpCraftRefused when the book holds no such recipe
     */
    public function recipe(string $code): Recipe
    {
        if (!$this->book->has($code)) {
            throw LarpCraftRefused::because(\sprintf('The recipe book holds no recipe "%s".', $code));
        }

        return $this->book->recipe($code);
    }

    /**
     * The rules of a recipe: those given, or none for a recipe the rules leave out.
     *
     * @throws LarpCraftRefused when the book holds no such recipe
     */
    public function rules(string $code): LarpRecipe
    {
        return $this->rules[$this->recipe($code)->code] ?? LarpRecipe::none($code);
    }
}
