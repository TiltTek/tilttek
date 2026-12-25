<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes\Exception;

use DomainException;

/**
 * No recipe has the identifier, or none the member may see.
 */
final class RecipeNotFound extends DomainException implements PaintRecipesExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No recipe "%s".', $id));
    }
}
