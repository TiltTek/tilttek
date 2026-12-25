<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes\Contract;

use Tilttek\PaintRecipes\Exception\RecipeConflict;
use Tilttek\PaintRecipes\Paint;
use Tilttek\PaintRecipes\Recipe;
use Tilttek\PaintRecipes\SamePot;

/**
 * Keeps the recipes, the paints each member owns and the names they declared to be the same pot. The service checks
 * every rule before it writes; the store keeps what it is given, and saves a recipe only over the revision it was read
 * at, so that two writers never both revise it.
 */
interface RecipeStoreInterface
{
    /** The recipe, or null when none has the identifier. */
    public function recipe(string $id): ?Recipe;

    /**
     * The recipes of the author, in the order they were written.
     *
     * @return list<Recipe>
     */
    public function recipes(string $author): array;

    /**
     * The recipes adapted from the original, in the order they were written.
     *
     * @return list<Recipe>
     */
    public function adaptationsOf(string $original): array;

    /**
     * @throws RecipeConflict when the recipe does not follow the revision kept: another writer saved it first
     */
    public function saveRecipe(Recipe $recipe): void;

    /** Forgets the recipe; the recipes adapted from it keep their origin. */
    public function removeRecipe(string $id): void;

    /**
     * Makes anonymous the origin of every recipe adapted from one of the author, removed or not, and moves each one
     * revision on: a writer who read it before cannot bring the name back.
     */
    public function anonymizeOrigins(string $author): void;

    /**
     * The paints the member owns, in the order they were added.
     *
     * @return list<Paint>
     */
    public function paints(string $member): array;

    /** Keeps the paint, or replaces the one with the same key, which stays marked almost empty if it was. */
    public function savePaint(string $member, Paint $paint): void;

    /** Forgets the paint and its mark. */
    public function removePaint(string $member, string $key): void;

    /**
     * The paints of the member marked almost empty, in the order they were added.
     *
     * @return list<Paint>
     */
    public function lowPaints(string $member): array;

    /** Marks the paint almost empty, or no longer so; does nothing when the member does not own it. */
    public function markPaint(string $member, string $key, bool $low): void;

    /**
     * The pairs of names the member declared to be the same pot, in the order they were declared.
     *
     * @return list<SamePot>
     */
    public function samePots(string $member): array;

    /** Keeps the pair, or replaces the one with the same key. */
    public function saveSamePot(string $member, SamePot $same): void;

    public function removeSamePot(string $member, string $key): void;
}
