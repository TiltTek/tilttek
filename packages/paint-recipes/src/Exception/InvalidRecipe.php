<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: an identifier out of its shape, a text too long or blank, a colour out of its form, a
 * count out of its range, an origin named by half, a paint named twice in a step or a mix, a pot declared the same as itself, a paint marked
 * almost empty that is not on the shelf, a recipe or an inventory past its limits.
 */
final class InvalidRecipe extends InvalidArgumentException implements PaintRecipesExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
