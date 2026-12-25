<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes;

use Tilttek\PaintRecipes\Contract\RecipeStoreInterface;
use Tilttek\PaintRecipes\Exception\InvalidRecipe;
use Tilttek\PaintRecipes\Exception\NotAllowed;
use Tilttek\PaintRecipes\Exception\RecipeConflict;
use Tilttek\PaintRecipes\Exception\RecipeNotFound;
use Tilttek\PaintRecipes\Internal\Guard;
use Tilttek\PaintRecipes\Internal\PotNames;

/**
 * The painting recipes of the members and the paints they own: writing, revising and sharing a recipe, adapting one
 * shared by another member, and reading what is missing from the shelf to paint it and what to buy again.
 */
final readonly class PaintRecipes
{
    public const int MAX_RECIPES = 1_000;

    public const int MAX_PAINTS = 2_000;

    public const int MAX_SAME_POTS = 2_000;

    public function __construct(
        private RecipeStoreInterface $store,
    ) {
    }

    /**
     * @throws InvalidRecipe  when the recipe is not new, names an origin, or the author already has 1 000
     * @throws RecipeConflict when a recipe already has the identifier
     */
    public function write(Recipe $recipe): Recipe
    {
        if (0 !== $recipe->revision) {
            throw InvalidRecipe::because('A recipe is written new, never saved before.');
        }

        if ($recipe->origin instanceof Origin) {
            throw InvalidRecipe::because('A recipe is adapted with adapt(), which links it to its original.');
        }

        return $this->add($recipe);
    }

    /**
     * @throws RecipeNotFound when no recipe has the identifier, or the member may not see it
     */
    public function recipe(string $id, string $viewer): Recipe
    {
        $recipe = $this->store->recipe($id);

        if (!$recipe instanceof Recipe || !$recipe->isSeenBy($viewer)) {
            throw RecipeNotFound::withId($id);
        }

        return $recipe;
    }

    /**
     * The author's recipes the member may see: all of them for the author, the shared ones for anyone else.
     *
     * @return list<Recipe>
     */
    public function recipes(string $author, string $viewer): array
    {
        return $this->seen($this->store->recipes($author), $viewer);
    }

    /**
     * The recipes adapted from this one that the member may see. The author counts too: an identifier taken again after
     * a removal does not bring another author the adaptations of the first.
     *
     * @return list<Recipe>
     *
     * @throws RecipeNotFound when no recipe has the identifier, or the member may not see it
     */
    public function adaptations(string $id, string $viewer): array
    {
        $original = $this->recipe($id, $viewer);
        $adaptations = array_filter($this->store->adaptationsOf($original->id), static fn (Recipe $recipe): bool => $recipe->origin?->author === $original->author);

        return $this->seen($adaptations, $viewer);
    }

    /**
     * Replaces the name, the steps and the subject, over the revision the author read.
     *
     * @param list<Step> $steps
     *
     * @throws RecipeNotFound when no recipe has the identifier, or the member may not see it
     * @throws NotAllowed     when the member is not its author
     * @throws InvalidRecipe  when a value is out of its shape
     * @throws RecipeConflict when the recipe was saved since the revision read
     */
    public function revise(string $id, string $name, array $steps, ?string $subject, int $read, string $by): Recipe
    {
        return $this->save($this->authored($id, $by)->revisedAs($name, $steps, $subject, $read));
    }

    /**
     * Shows the recipe to the other members, or hides it again.
     *
     * @throws RecipeNotFound when no recipe has the identifier, or the member may not see it
     * @throws NotAllowed     when the member is not its author
     * @throws RecipeConflict when the recipe was saved by another writer in the meantime
     */
    public function share(string $id, bool $shared, string $by): Recipe
    {
        return $this->save($this->authored($id, $by)->sharedAs($shared));
    }

    /**
     * Forgets the recipe; the recipes adapted from it still name it and its author, until anonymizeCredit().
     *
     * @throws RecipeNotFound when no recipe has the identifier, or the member may not see it
     * @throws NotAllowed     when the member is not its author
     */
    public function remove(string $id, string $by): void
    {
        $this->store->removeRecipe($this->authored($id, $by)->id);
    }

    /**
     * Copies a recipe the member may see into a new private one of theirs, linked to the original.
     *
     * @throws RecipeNotFound when no recipe has the identifier, or the member may not see it
     * @throws InvalidRecipe  when an identifier is out of its shape, or the member already has 1 000 recipes
     * @throws RecipeConflict when a recipe already has the new identifier
     */
    public function adapt(string $original, string $id, string $by): Recipe
    {
        return $this->add($this->recipe($original, $by)->adaptedBy($id, $by));
    }

    /**
     * Takes the author's name out of the recipes adapted from theirs, those of other members included, for whoever
     * leaves and does not want the credit to stay. It cannot be undone. The application asks for the member signed in,
     * and removes their recipes first: a recipe adapted afterwards would name them again.
     *
     * @throws InvalidRecipe when the identifier is out of its shape
     */
    public function anonymizeCredit(string $author): void
    {
        $this->store->anonymizeOrigins(Guard::identifier($author, 'an author'));
    }

    /**
     * Adds the paint to the member's shelf; a paint already there is kept as given now, still marked almost empty if it
     * was.
     *
     * @throws InvalidRecipe when the member already owns 2 000 other paints
     */
    public function addPaint(string $member, Paint $paint): void
    {
        Guard::identifier($member, 'a member');
        $owned = $this->ownedKeys($member);

        if (!isset($owned[$paint->key]) && \count($owned) >= self::MAX_PAINTS) {
            throw InvalidRecipe::because(\sprintf('A shelf holds %d paints at most.', self::MAX_PAINTS));
        }

        $this->store->savePaint($member, $paint);
    }

    public function removePaint(string $member, Paint $paint): void
    {
        $this->store->removePaint($member, $paint->key);
    }

    /**
     * Marks a paint of the member's shelf almost empty, or no longer so once bought again.
     *
     * @throws InvalidRecipe when the paint is not on the shelf under this name
     */
    public function markLow(string $member, Paint $paint, bool $low = true): void
    {
        if (!isset($this->ownedKeys($member)[$paint->key])) {
            throw InvalidRecipe::because('Only a paint on the shelf is marked almost empty.');
        }

        $this->store->markPaint($member, $paint->key, $low);
    }

    /**
     * The paints of the shelf marked almost empty, private to the member like the shelf.
     *
     * @return list<Paint>
     */
    public function lowPaints(string $member): array
    {
        return $this->store->lowPaints($member);
    }

    /**
     * The paints to buy again: those marked almost empty, each pot once, without those the member also owns under
     * another name with enough left.
     *
     * @return list<Paint>
     */
    public function toBuyAgain(string $member): array
    {
        $names = $this->potNames($member);
        $low = $this->store->lowPaints($member);
        $lowKeys = array_fill_keys(array_map(static fn (Paint $paint): string => $paint->key, $low), true);
        $enough = [];

        foreach ($this->store->paints($member) as $paint) {
            if (!isset($lowKeys[$paint->key])) {
                $enough[$names->of($paint)] = true;
            }
        }

        $again = [];

        foreach ($low as $paint) {
            $pot = $names->of($paint);

            if (!isset($enough[$pot])) {
                $again[$pot] ??= $paint;
            }
        }

        return array_values($again);
    }

    /**
     * Declares that two names are the same pot, for this member only; a pair already declared is kept as given now.
     * Names chain: when A is B and B is C, A is C.
     *
     * @throws InvalidRecipe when the member already declared 2 000 other pairs
     */
    public function declareSamePot(string $member, SamePot $same): void
    {
        Guard::identifier($member, 'a member');
        $declared = $this->store->samePots($member);

        if (\count($declared) >= self::MAX_SAME_POTS && !array_any($declared, static fn (SamePot $kept): bool => $kept->key === $same->key)) {
            throw InvalidRecipe::because(\sprintf('A member declares %d pairs of names at most.', self::MAX_SAME_POTS));
        }

        $this->store->saveSamePot($member, $same);
    }

    /** Forgets that the two names are the same pot, in whichever order they were declared. */
    public function forgetSamePot(string $member, SamePot $same): void
    {
        $this->store->removeSamePot($member, $same->key);
    }

    /**
     * The pairs of names the member declared, private to them like the shelf.
     *
     * @return list<SamePot>
     */
    public function samePots(string $member): array
    {
        return $this->store->samePots($member);
    }

    /**
     * The paints on the member's shelf, private to them: the application asks for the member signed in.
     *
     * @return list<Paint>
     */
    public function shelf(string $member): array
    {
        return $this->store->paints($member);
    }

    /**
     * The paints the member lacks for the recipe, in the order of its steps, each pot once: for each step where the
     * member owns neither its paint, or all the paints of its mix, nor one of its alternatives, the paint of the step or
     * those lacking from its mix. A paint is owned under any name the member declared for its pot, almost empty or not.
     *
     * @return list<Paint>
     *
     * @throws RecipeNotFound when no recipe has the identifier, or the member may not see it
     */
    public function missing(string $recipe, string $member): array
    {
        $steps = $this->recipe($recipe, $member)->steps;
        $names = $this->potNames($member);
        $owned = array_fill_keys(array_map($names->of(...), $this->store->paints($member)), true);
        $isLacking = static fn (Paint $paint): bool => !isset($owned[$names->of($paint)]);
        $missing = [];

        foreach ($steps as $step) {
            if (array_any($step->choices(), static fn (Paint|Mix $choice): bool => !array_any(self::paintsOf($choice), $isLacking))) {
                continue;
            }

            foreach (array_filter(self::paintsOf($step->paint), $isLacking) as $paint) {
                $missing[$names->of($paint)] ??= $paint;
            }
        }

        return array_values($missing);
    }

    /**
     * @param array<int, Recipe> $recipes
     *
     * @return list<Recipe>
     */
    private function seen(array $recipes, string $viewer): array
    {
        return array_values(array_filter($recipes, static fn (Recipe $recipe): bool => $recipe->isSeenBy($viewer)));
    }

    /**
     * @return array<string, true>
     */
    private function ownedKeys(string $member): array
    {
        return array_fill_keys(array_map(static fn (Paint $paint): string => $paint->key, $this->store->paints($member)), true);
    }

    private function potNames(string $member): PotNames
    {
        return new PotNames($this->store->samePots($member));
    }

    /**
     * @return list<Paint>
     */
    private static function paintsOf(Paint|Mix $choice): array
    {
        return $choice instanceof Mix ? $choice->paints() : [$choice];
    }

    private function add(Recipe $recipe): Recipe
    {
        if ($this->store->recipe($recipe->id) instanceof Recipe) {
            throw RecipeConflict::because(\sprintf('A recipe "%s" already exists.', $recipe->id));
        }

        if (\count($this->store->recipes($recipe->author)) >= self::MAX_RECIPES) {
            throw InvalidRecipe::because(\sprintf('An author keeps %d recipes at most.', self::MAX_RECIPES));
        }

        return $this->save($recipe);
    }

    /**
     * @throws RecipeNotFound when no recipe has the identifier, or the member may not see it
     * @throws NotAllowed     when the member is not its author
     */
    private function authored(string $id, string $by): Recipe
    {
        $recipe = $this->recipe($id, $by);

        if ($recipe->author !== $by) {
            throw NotAllowed::because('Only the author changes a recipe.');
        }

        return $recipe;
    }

    private function save(Recipe $recipe): Recipe
    {
        $saved = $recipe->saved();
        $this->store->saveRecipe($saved);

        return $saved;
    }
}
