<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes\Exception;

use DomainException;

/**
 * A change the recipes cannot take: an identifier already taken, or a recipe another writer saved first.
 */
final class RecipeConflict extends DomainException implements PaintRecipesExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
