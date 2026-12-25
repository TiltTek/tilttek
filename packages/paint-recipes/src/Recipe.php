<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes;

use Tilttek\PaintRecipes\Exception\InvalidRecipe;
use Tilttek\PaintRecipes\Internal\Guard;

/**
 * A painting recipe, its steps in order. It is its author's own: others see it only once shared, and a recipe adapted
 * from it keeps its origin.
 */
final readonly class Recipe
{
    public const int MAX_NAME_BYTES = 200;

    public const int MAX_SUBJECT_BYTES = 200;

    public const int MAX_STEPS = 50;

    public string $name;

    public ?string $subject;

    /**
     * @param list<Step>  $steps    in the order they are painted
     * @param string|null $subject  what it paints: bone, rusted armour, a cloak
     * @param Origin|null $origin   the recipe it was adapted from
     * @param bool        $shared   whether members other than the author may see it
     * @param int         $revision how many times the store has saved it: 0 for a recipe not kept yet
     *
     * @throws InvalidRecipe when a value is out of its shape, or the recipe names itself as its origin
     */
    public function __construct(
        public string $id,
        public string $author,
        string $name,
        public array $steps,
        ?string $subject = null,
        public ?Origin $origin = null,
        public bool $shared = false,
        public int $revision = 0,
    ) {
        Guard::identifier($id, 'a recipe');
        Guard::identifier($author, 'an author');
        $this->name = Guard::text($name, self::MAX_NAME_BYTES, 'The name of a recipe');
        $this->subject = null === $subject ? null : Guard::text($subject, self::MAX_SUBJECT_BYTES, 'The subject of a recipe');
        Guard::range(\count($steps), 1, self::MAX_STEPS, 'The steps of a recipe');

        if ($origin?->recipe === $id) {
            throw InvalidRecipe::because('A recipe is not adapted from itself.');
        }

        Guard::range($revision, 0, \PHP_INT_MAX, 'The revision of a recipe');
    }

    /**
     * The recipe kept once more, one revision on.
     *
     * @throws InvalidRecipe when no revision follows: the one read came from a request, not from a store
     */
    public function saved(): self
    {
        Guard::range($this->revision, 0, \PHP_INT_MAX - 1, 'The revision of a recipe to save');

        return $this->with(revision: $this->revision + 1);
    }

    public function sharedAs(bool $shared): self
    {
        return $this->with(shared: $shared);
    }

    /**
     * @param list<Step> $steps
     */
    public function revisedAs(string $name, array $steps, ?string $subject, int $revision): self
    {
        return new self($this->id, $this->author, $name, $steps, $subject, $this->origin, $this->shared, $revision);
    }

    /**
     * A private copy for the member, linked to this one; the photos stay with the original, since they show its
     * author's work.
     */
    public function adaptedBy(string $id, string $author): self
    {
        $steps = array_map(static fn (Step $step): Step => $step->withoutPhoto(), $this->steps);

        return new self($id, $author, $this->name, $steps, $this->subject, new Origin($this->id, $this->author));
    }

    /** The same recipe, still said to be adapted, without the name of the original nor of its author. */
    public function withAnonymousOrigin(): self
    {
        return new self($this->id, $this->author, $this->name, $this->steps, $this->subject, Origin::anonymous(), $this->shared, $this->revision);
    }

    public function isSeenBy(string $member): bool
    {
        return $this->shared || $member === $this->author;
    }

    private function with(?bool $shared = null, ?int $revision = null): self
    {
        return new self($this->id, $this->author, $this->name, $this->steps, $this->subject, $this->origin, $shared ?? $this->shared, $revision ?? $this->revision);
    }
}
