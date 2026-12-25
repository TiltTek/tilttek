<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes;

use Tilttek\PaintRecipes\Exception\InvalidRecipe;
use Tilttek\PaintRecipes\Internal\Guard;

/**
 * The recipe another one was adapted from, and its author: the credit stays when the original is removed. Anonymous
 * when the author asked for it: it names neither, since the recipe would lead back to them.
 */
final readonly class Origin
{
    /**
     * @throws InvalidRecipe when an identifier is out of its shape, or only one of the two is given
     */
    public function __construct(
        public ?string $recipe,
        public ?string $author,
    ) {
        if (null === $recipe && null === $author) {
            return;
        }

        if (null === $recipe || null === $author) {
            throw InvalidRecipe::because('An origin names both the recipe and its author, or neither when it is anonymous.');
        }

        Guard::identifier($recipe, 'a recipe');
        Guard::identifier($author, 'an author');
    }

    public static function anonymous(): self
    {
        return new self(null, null);
    }

    public function isAnonymous(): bool
    {
        return null === $this->author;
    }
}
