<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes\Store;

use Override;
use Tilttek\PaintRecipes\Contract\RecipeStoreInterface;
use Tilttek\PaintRecipes\Exception\RecipeConflict;
use Tilttek\PaintRecipes\Paint;
use Tilttek\PaintRecipes\Recipe;
use Tilttek\PaintRecipes\SamePot;

/**
 * The recipes and the inventories in memory, for tests: they last as long as the object.
 */
final class InMemoryRecipeStore implements RecipeStoreInterface
{
    /** @var array<string, Recipe> by identifier, in the order first kept */
    private array $recipes = [];

    /** @var array<string, array<string, Paint>> by member, then by key, in the order first kept */
    private array $paints = [];

    /** @var array<string, array<string, true>> by member, the keys of the paints almost empty */
    private array $low = [];

    /** @var array<string, array<string, SamePot>> by member, then by key, in the order first declared */
    private array $samePots = [];

    #[Override]
    public function recipe(string $id): ?Recipe
    {
        return $this->recipes[$id] ?? null;
    }

    #[Override]
    public function recipes(string $author): array
    {
        return array_values(array_filter($this->recipes, static fn (Recipe $recipe): bool => $recipe->author === $author));
    }

    #[Override]
    public function adaptationsOf(string $original): array
    {
        return array_values(array_filter($this->recipes, static fn (Recipe $recipe): bool => $recipe->origin?->recipe === $original));
    }

    #[Override]
    public function saveRecipe(Recipe $recipe): void
    {
        if ($recipe->revision !== ($this->recipe($recipe->id)->revision ?? 0) + 1) {
            throw RecipeConflict::because(\sprintf('The recipe "%s" has changed since it was read: reload it and try again.', $recipe->id));
        }

        $this->recipes[$recipe->id] = $recipe;
    }

    #[Override]
    public function removeRecipe(string $id): void
    {
        unset($this->recipes[$id]);
    }

    #[Override]
    public function anonymizeOrigins(string $author): void
    {
        foreach ($this->recipes as $id => $recipe) {
            if ($recipe->origin?->author === $author) {
                $this->recipes[$id] = $recipe->withAnonymousOrigin()->saved();
            }
        }
    }

    #[Override]
    public function paints(string $member): array
    {
        return array_values($this->paints[$member] ?? []);
    }

    #[Override]
    public function savePaint(string $member, Paint $paint): void
    {
        $this->paints[$member][$paint->key] = $paint;
    }

    #[Override]
    public function removePaint(string $member, string $key): void
    {
        unset($this->paints[$member][$key], $this->low[$member][$key]);
    }

    #[Override]
    public function lowPaints(string $member): array
    {
        return array_values(array_intersect_key($this->paints[$member] ?? [], $this->low[$member] ?? []));
    }

    #[Override]
    public function markPaint(string $member, string $key, bool $low): void
    {
        if ($low && isset($this->paints[$member][$key])) {
            $this->low[$member][$key] = true;
        } else {
            unset($this->low[$member][$key]);
        }
    }

    #[Override]
    public function samePots(string $member): array
    {
        return array_values($this->samePots[$member] ?? []);
    }

    #[Override]
    public function saveSamePot(string $member, SamePot $same): void
    {
        $this->samePots[$member][$same->key] = $same;
    }

    #[Override]
    public function removeSamePot(string $member, string $key): void
    {
        unset($this->samePots[$member][$key]);
    }
}
